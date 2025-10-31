<?php

namespace App\Services;

use App\Entity\Order;
use App\Enum\PaymentStatus;
use Stripe\Stripe;
use Stripe\PaymentIntent;
use Stripe\Exception\ApiErrorException;
use Psr\Log\LoggerInterface;
use Doctrine\ORM\EntityManagerInterface;
use Stripe\Checkout\Session;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Component\HttpFoundation\Request;

class PaymentHandler
{
    public function __construct(
        private LoggerInterface $logger,
        private EntityManagerInterface $entityManager,
        private ParameterBagInterface $param,

    ) {}

    public function processPayment(Order $order, string $paymentMethodId): PaymentIntent
    {
        if (!$this->validateOrderForPayment($order)) {
            throw new \RuntimeException('Invalid order for payment');
        }

        try {
            Stripe::setApiKey($_ENV['STRIPE_SECRET']);

            $paymentIntent = $this->createPaymentIntent($order, $paymentMethodId);
            $this->handlePaymentConfirmation($order, $paymentIntent);

            return $paymentIntent;
        } catch (ApiErrorException $e) {
            $this->handleStripeError($order, $e);
            throw $e;
        } catch (\Exception $e) {
            $this->handleGenericError($order, $e);
            throw $e;
        }
    }

    private function validateOrderForPayment(Order $order): bool
    {
        if ($order->getPrice() === null || $order->getPrice() <= 0) {
            $this->logger->warning('Order payment skipped: Invalid price for Order ID {orderId}', [
                'orderId' => $order->getId()
            ]);
            return false;
        }

        if ($order->getPaymentStatus() === PaymentStatus::PAID) {
            $this->logger->warning('Order payment skipped: Already paid for Order ID {orderId}', [
                'orderId' => $order->getId()
            ]);
            return false;
        }

        return true;
    }

    private function createPaymentIntent(Order $order, string $paymentMethodId): PaymentIntent
    {
        return PaymentIntent::create([
            'amount' => $this->convertToCents($order->getPrice()),
            'currency' => 'eur',
            'payment_method' => $paymentMethodId,
            'confirm' => true,
            'automatic_payment_methods' => [
                'enabled' => true,
                'allow_redirects' => 'never',
            ],
            'metadata' => [
                'order_id' => $order->getId(),
            ],
            'description' => sprintf('Payment for Order ID %d', $order->getId()),
        ]);
    }

    private function handlePaymentConfirmation(Order $order, PaymentIntent $paymentIntent): void
    {
        if ($paymentIntent->status === 'requires_action') {
            $this->handle3DSecure($order, $paymentIntent);
            return;
        }

        if ($paymentIntent->status === 'succeeded') {
            $this->completePayment($order, $paymentIntent);
            return;
        }

        throw new \RuntimeException('Unexpected payment status: ' . $paymentIntent->status);
    }

    private function completePayment(Order $order, PaymentIntent $paymentIntent): void
    {
        $order->setPaymentIntentId($paymentIntent->id);
        $order->setPaymentStatus(PaymentStatus::PAID);
        // $order->setPaymentProcessedAt(new \DateTimeImmutable());

        $this->entityManager->flush();

        $this->logger->info('Successful payment for Order ID {orderId}', [
            'orderId' => $order->getId(),
            'paymentIntent' => $paymentIntent->id
        ]);
    }

    private function handle3DSecure(Order $order, PaymentIntent $paymentIntent): void
    {
        $order->setPaymentIntentId($paymentIntent->id);
        $order->setPaymentStatus(PaymentStatus::_3D_SECURE_REQUIRED);

        $this->entityManager->flush();

        $this->logger->info('3D Secure required for Order ID {orderId}', [
            'orderId' => $order->getId(),
            'paymentIntent' => $paymentIntent->id
        ]);
    }

    private function convertToCents(float $amount): int
    {
        return (int) round($amount * 100);
    }

    private function handleStripeError(Order $order, ApiErrorException $e): void
    {
        $order->setPaymentStatus(PaymentStatus::FAILED);
        $this->entityManager->flush();

        $this->logger->error('Stripe API error for Order ID {orderId}: {error}', [
            'orderId' => $order->getId(),
            'error' => $e->getMessage(),
            'stripeCode' => $e->getStripeCode(),
            'httpStatus' => $e->getHttpStatus()
        ]);

        throw new \RuntimeException('Payment processing failed: ' . $e->getMessage());
    }

    private function handleGenericError(Order $order, \Exception $e): void
    {
        $order->setPaymentStatus(PaymentStatus::FAILED);
        $this->entityManager->flush();

        $this->logger->critical('Payment system error for Order ID {orderId}: {error}', [
            'orderId' => $order->getId(),
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString()
        ]);

        throw new \RuntimeException('Payment system error: ' . $e->getMessage());
    }

    public function createCheckoutSession(Order $order): Session
    {
        try {
            Stripe::setApiKey($_ENV['STRIPE_SECRET']);

            $session = Session::create([
                'payment_method_types' => ['card'],
                'line_items' => [
                    [
                        'price_data' => [
                            'currency' => 'eur',
                            'product_data' => [
                                'name' => 'Order #' . $order->getId(),
                            ],
                            'unit_amount' => $this->convertToCents($order->getPrice()),
                        ],
                        'quantity' => 1,
                    ]
                ],
                'mode' => 'payment',
                'success_url' => $this->param->get('successUrl') . '?session_id={CHECKOUT_SESSION_ID}',
                'cancel_url' => $this->param->get('cancelUrl') . '?session_id={CHECKOUT_SESSION_ID}',
                'metadata' => [
                    'order_id' => $order->getId()
                ],
            ]);

            $order->setStripeSessionId($session->id);
            $this->entityManager->flush();

            return $session;
        } catch (ApiErrorException $e) {
            $this->logger->error('Stripe Checkout Session error', [
                'error' => $e->getMessage(),
                'order_id' => $order->getId()
            ]);
            throw new \RuntimeException('Payment session creation failed: ' . $e->getMessage());
        }
    }

    public function retrieveStripeSession(string $sessionId): \Stripe\Checkout\Session
    {
        Stripe::setApiKey($_ENV['STRIPE_SECRET']);

        return \Stripe\Checkout\Session::retrieve($sessionId);
    }

    // In your PaymentHandler service
    public function expireSession(string $sessionId): void
    {
        try {
            // Retrieve the session instance first
            $session = Session::retrieve($sessionId);

            // Call expire() on the instance
            $session->expire();
        } catch (ApiErrorException $e) {
            $this->logger->error('Stripe session expiration failed', [
                'sessionId' => $sessionId,
                'error' => $e->getMessage()
            ]);
            throw new \RuntimeException('Failed to expire Stripe session');
        }
    }

    public function verifyPaymentStatus(\Stripe\Checkout\Session $session, Order $order): string
    {
        // Check if payment is already marked as paid
        if ($order->getPaymentStatus() === PaymentStatus::PAID) {
            return PaymentStatus::PAID->value;
        }

        // Update order status based on Stripe session
        switch ($session->payment_status) {
            case 'paid':
                $order->setPaymentStatus(PaymentStatus::PAID);
                // $order->setPaymentDate(new \DateTimeImmutable());
                break;

            case 'unpaid':
                $order->setPaymentStatus(PaymentStatus::FAILED);
                break;

            case 'no_payment_required':
                $order->setPaymentStatus(PaymentStatus::PENDING);
                break;
        }

        $this->entityManager->flush();

        return $order->getPaymentStatus()->value;
    }
}
