<?php
// src/Controller/StripePaymentController.php

namespace App\Controller;

use App\Entity\Order;
use App\Enum\PaymentStatus;
use App\Services\PaymentHandler;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Stripe\Checkout\Session;
use Stripe\Exception\ApiErrorException;
use Stripe\Stripe;
use Stripe\PaymentIntent;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class StripePaymentController extends AbstractController
{
    public function __construct(
        private PaymentHandler $paymentHandler,
        private EntityManagerInterface $entityManager
    ) {}


    #[Route('/api/stripe/pay', name: 'stripe_create_payment_intent', methods: ['POST'])]
    public function createPaymentIntent(Request $request, LoggerInterface $logger): JsonResponse
    {
        // Retrieve the secret key from configuration (configured in config/services.yaml or .env)
        Stripe::setApiKey($_ENV['STRIPE_SECRET']);

        // Decode JSON data sent from the client
        $data = json_decode($request->getContent(), true);

        // Validate the incoming data (e.g., amount and currency)
        if (!isset($data['amount']) || !is_numeric($data['amount'])) {
            return new JsonResponse(['error' => 'Invalid amount provided.'], 400);
        }
        $amount = (int) $data['amount'];
        // For example, enforce an amount between 50 cents and $10,000 (in cents)
        if ($amount < 50 || $amount > 1000000) {
            return new JsonResponse(['error' => 'Invalid amount value.'], 400);
        }

        $currency = strtolower($data['currency'] ?? 'usd');
        $allowedCurrencies = ['usd', 'eur'];
        if (!in_array($currency, $allowedCurrencies, true)) {
            return new JsonResponse(['error' => 'Currency not allowed.'], 400);
        }

        try {
            // Create a PaymentIntent with the validated parameters
            $paymentIntent = PaymentIntent::create([
                'amount'       => $amount,
                'currency'     => $currency,
                'description'  => 'Binaryboxtuts Payment Test',
                // 'metadata'     => [
                //     // Add metadata if needed (e.g., order or user ID)
                //     'order_id' => 'order_' . uniqid(),
                // ],
            ]);

            return new JsonResponse([
                'clientSecret' => $paymentIntent->client_secret,
            ]);
        } catch (\Exception $e) {
            // Log the detailed error and return a generic message to the client
            $logger->error('Stripe PaymentIntent creation failed: ' . $e->getMessage());
            return new JsonResponse([
                'error' => 'Payment processing error. Please try again later.',
            ], 500);
        }
    }

    #[Route('/api/payment', name: 'create_payment', methods: ['POST'])]
    public function createPayment(
        Request $request,
    ): JsonResponse {
        $data = json_decode($request->getContent(), true);

        $order = $this->entityManager->getRepository(Order::class)->findOneBy(['id' => $data['orderId']]);
        if (!$order) {
            return new JsonResponse(['error' => 'Order not found'], 404);
        }

        try {
            $paymentIntent = $this->paymentHandler->processPayment($order, $data['paymentMethodId']);
            return new JsonResponse([
                'status' => $order->getPaymentStatus(),
                'clientSecret' => $paymentIntent->client_secret,
            ]);
        } catch (\Exception $e) {
            return new JsonResponse(['error' => $e->getMessage()], 400);
        }
    }

    #[Route('/api/create-checkout-session', name: 'create_checkout_session', methods: ['POST'])]
    public function createCheckoutSession(
        Request $request
    ): JsonResponse {
        $data = json_decode($request->getContent(), true);

        $order = $this->entityManager->getRepository(Order::class)->find($data['orderId']);
        if (!$order) {
            return new JsonResponse(['error' => 'Order not found'], 404);
        }

        try {
            $session = $this->paymentHandler->createCheckoutSession($order);
            return new JsonResponse(['redirectUrl' => $session->url]);
        } catch (\Exception $e) {
            return new JsonResponse(['error' => $e->getMessage()], 400);
        }
    }

    #[Route('/api/cancel-payment', name: 'cancel_payment', methods: ['GET'])]
    public function cancelPayment(
        Request $request,
        LoggerInterface $logger
    ): JsonResponse {
        $sessionId = $request->query->get('session_id');

        if (!$sessionId) {
            return new JsonResponse(['error' => 'session_id parameter required'], 400);
        }

        try {
            // 1. Retrieve Stripe session through the PaymentHandler
            $session = $this->paymentHandler->retrieveStripeSession($sessionId);

            // 2. Find associated order
            $order = $this->entityManager->getRepository(Order::class)
                ->findOneBy(['stripeSessionId' => $sessionId]);

            if (!$order) {
                return new JsonResponse(['error' => 'Order not found'], 404);
            }

            // 3. Update order status
            $order->setPaymentStatus(PaymentStatus::FAILED);
            $this->entityManager->flush();

            // 4. Expire the Stripe session using the instance method
            $this->paymentHandler->expireSession($sessionId);

            return new JsonResponse([
                'status' => 'FAILED',
                'orderId' => $order->getId(),
                'message' => 'Payment successfully cancelled'
            ]);
        } catch (ApiErrorException $e) {
            $logger->error('Stripe cancellation error: ' . $e->getMessage());
            return new JsonResponse([
                'error' => 'Stripe API error',
                'message' => $e->getMessage()
            ], 400);
        } catch (\Exception $e) {
            $logger->error('Payment cancellation failed: ' . $e->getMessage());
            return new JsonResponse([
                'error' => 'Payment cancellation failed',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    #[Route('/api/retry-payment', name: 'retry_payment', methods: ['POST'])]
    public function retryPayment(
        Request $request,
        EntityManagerInterface $em,
        PaymentHandler $paymentHandler
    ): JsonResponse {
        $data = json_decode($request->getContent(), true);
        $sessionId = $data['sessionId'] ?? null;

        try {
            // Get existing session
            $session = $paymentHandler->retrieveStripeSession($sessionId);
            $order = $em->getRepository(Order::class)
                ->findOneBy(['stripeSessionId' => $sessionId]);

            if (!$order) {
                return new JsonResponse(['error' => 'Order not found'], 404);
            }

            // Check if session is still valid
            if ($session->payment_status === 'unpaid' && $session->status === 'open') {
                return new JsonResponse(['newSessionUrl' => $session->url]);
            }

            // Create new session if expired
            $newSession = $paymentHandler->createCheckoutSession($order);

            // Update order with new session ID
            $order->setStripeSessionId($newSession->id);
            $em->flush();

            return new JsonResponse(['newSessionUrl' => $newSession->url]);
        } catch (ApiErrorException $e) {
            return new JsonResponse([
                'error' => 'Stripe API error',
                'message' => $e->getMessage()
            ], 400);
        } catch (\Exception $e) {
            return new JsonResponse([
                'error' => 'Payment retry failed',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    // In PaymentHandler service
    public function retrieveSession(string $sessionId): Session
    {
        return Session::retrieve($sessionId);
    }

    #[Route('/api/verify-payment', name: 'verify_payment', methods: ['GET'])]
    public function verifyPayment(
        Request $request,
    ): JsonResponse {
        $sessionId = $request->query->get('session_id');

        if (!$sessionId) {
            return new JsonResponse(['error' => 'session_id parameter required'], 400);
        }

        try {
            // 1. Retrieve Stripe session
            $session = $this->paymentHandler->retrieveStripeSession($sessionId);

            // 2. Find associated order
            $order = $this->entityManager->getRepository(Order::class)->findOneBy([
                'stripeSessionId' => $sessionId
            ]);

            if (!$order) {
                return new JsonResponse(['error' => 'Order not found'], 404);
            }

            // 3. Verify payment status
            $paymentStatus = $this->paymentHandler->verifyPaymentStatus($session, $order);

            return new JsonResponse([
                'status' => $paymentStatus,
                'orderId' => $order->getId(),
                'amount' => $order->getPrice(),
                'currency' => 'eur',
                'paymentDate' => $order->getUpdatedAt()?->format(\DateTimeInterface::ATOM)
            ]);
        } catch (ApiErrorException $e) {
            return new JsonResponse([
                'error' => 'Stripe API error',
                'message' => $e->getMessage()
            ], 400);
        } catch (\Exception $e) {
            return new JsonResponse([
                'error' => 'Payment verification failed',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    #[Route('/stripe/webhook', name: 'stripe_webhook', methods: ['POST'])]
    public function handleWebhook(Request $request): Response
    {
        $payload = json_decode($request->getContent(), true);

        switch ($payload['type']) {
            case 'checkout.session.completed':
                // Handle completed session
                break;
            case 'checkout.session.async_payment_succeeded':
                // Handle async payment success
                break;
            case 'checkout.session.async_payment_failed':
                // Handle async payment failure
                break;
        }

        return new Response('OK');
    }
}
