<?php
namespace App\Controller;

use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;

use App\Entity\OfflineOrder;
use App\Entity\Order;
use App\Enum\PaymentStatus;
use App\Services\InvoiceService;
use App\Services\OrderService;
use App\Services\PdfGeneratorService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Security\Http\Attribute\IsGranted;


class OrderController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private OrderService $orderService,
        private InvoiceService $invoiceService
    ) {}

    #[Route('/api/products-list', name: 'api_products_list', methods: ['GET'])]
    public function getProductsList(): JsonResponse
    {
        // Limite à 20 produits pour éviter les problèmes de performance
        $products = $this->entityManager->getRepository(\App\Entity\Product::class)->findBy([], null, 20);
        $result = array_map(function($product) {
            return [
                'id' => $product->getId(),
                'title' => $product->getTitle(),
            ];
        }, $products);
        return new JsonResponse($result);
    }

    #[Route('/api/cod-order', name: 'api_cod_order', methods: ['POST'])]
    public function codOrder(Request $request, MailerInterface $mailer): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        if (!$data || !isset($data['prenom'], $data['nom'], $data['adresse'], $data['telephone'])) {
            return new JsonResponse(['error' => 'Invalid data'], 400);
        }

        // Ici, le nom du produit doit être déterminé côté backend selon la sélection utilisateur (par exemple via un ID produit envoyé)
        // Pour l'exemple, on suppose que le frontend envoie un champ product_id et qu'on va chercher le nom du produit
        // Si le frontend envoie déjà le nom du produit, on l'utilise directement
        if (!empty($data['product_name'])) {
            $productName = $data['product_name'];
        } elseif (isset($data['product_id'])) {
            $product = $this->entityManager->getRepository(\App\Entity\Product::class)->find($data['product_id']);
            if ($product) {
                $productName = $product->getTitle();
                if (!$productName && method_exists($product, 'getFullTitle')) {
                    $productName = $product->getFullTitle();
                }
                if (!$productName) {
                    $productName = 'Produit sans nom';
                }
            } else {
                $productName = 'Produit inconnu';
            }
        } else {
            $productName = 'Non spécifié';
        }

        // Prépare l'email
        $email = (new Email())
            ->from('no-reply@argori.com')
            ->to('argoriconfi@gmail.com')
            ->subject('Nouvelle commande COD Maroc')
            ->text(
                "Prénom: " . $data['prenom'] . "\n" .
                "Nom: " . $data['nom'] . "\n" .
                "Adresse: " . $data['adresse'] . "\n" .
                "Téléphone: " . $data['telephone'] . "\n" .
                "Produit: " . $productName . "\n" .
                (isset($data['message']) ? ("Message: " . $data['message'] . "\n") : "")
            );

        // Envoi l'email
        $mailer->send($email);

        // (Optionnel) ici tu pourras ajouter l'appel à Google Sheets

        return new JsonResponse(['status' => 'ok']);
    }

    #[Route('api/order/status', name: 'today_total_price_ss', methods: ['PUT'])]
    public function updateOrderStaus(Request $request): Response
    {
        $postData = json_decode($request->getContent(), true);

        $this->orderService->updatePaymentStatus($postData['oid'], PaymentStatus::PAID);

        // $this->entityManager->getRepository(Order::class)->updatePaymentStatus($postData["oid"], PaymentStatus::PAID);

        return new Response('');
    }

    #[Route('/order/user', name: 'app_order_confirmation', methods: ['GET'])]
    public function orderUserNotify(): Response
    {
        $order = $this->entityManager->getRepository(Order::class)->find(12);

        if (!$order) {
            throw $this->createNotFoundException('Commande non trouvée.');
        }

        return $this->render('emails/order/order_confirmation_email.html.twig', [
            'order' => $order,
            'user' => $order->getUser(),
        ]);
    }

    #[Route('/orderoff/user', name: 'app_order_off_confirmation', methods: ['GET'])]
    public function offlineOrderUserNotify(): Response
    {
        $order = $this->entityManager->getRepository(OfflineOrder::class)->find(11);

        if (!$order) {
            throw $this->createNotFoundException('Commande non trouvée.');
        }

        return $this->render('emails/order/order_confirmation_offline.html.twig', [
            'order' => $order
        ]);
    }

    #[Route('/order/admin', name: 'app_order_admin_confirmation', methods: ['GET'])]
    public function orderAdminNotify(): Response
    {
        $order = $this->entityManager->getRepository(Order::class)->find(12);

        if (!$order) {
            throw $this->createNotFoundException('Commande non trouvée.');
        }

        return $this->render('emails/order/admin_order_notification.html.twig', [
            'order' => $order,
            'user' => $order->getUser(), // Pass the user object if needed
        ]);
    }

    #[Route('/orderoff/admin', name: 'app_order_off_admin_confirmation', methods: ['GET'])]
    public function offlineOrderAdminNotify(): Response
    {
        $order = $this->entityManager->getRepository(OfflineOrder::class)->find(1);

        if (!$order) {
            throw $this->createNotFoundException('Commande non trouvée.');
        }

        return $this->render('emails/order/admin_offline_order_notification.html.twig', [
            'order' => $order
        ]);
    }

    #[Route('/order/{id}/invoice', name: 'order_invoice')]
    public function generateInvoice(PdfGeneratorService $pdfGenerator, Order $order): Response
    {
        $orderData = [
            'reference' => $order->getReference(),
            'price' => $order->getPrice(),
            'items' => $order->getOrderItems()->toArray(), // Convert to array here
            'billingAddress' => $order->getBillingAddress(),
            'user' => $order->getUser(),
            'createdAt' => $order->getCreatedAt()
        ];

        $pdfContent = $pdfGenerator->generateOrderInvoice($orderData);

        $this->invoiceService->saveInvoiceToPublicFolder($orderData['reference'], $pdfContent);

        return new Response(
            $pdfContent,
            200,
            [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="invoice_' . $order->getReference() . '.pdf"'
            ]
        );
    }

    //%---------------------------------- 

    #[IsGranted('ROLE_ADMIN', message: 'You are not authorized to access this resource.')]
    #[Route('api/today-salles', name: 'today_total_price', methods: ['GET'])]
    public function getTodayTotalPrice(): Response
    {
        $totalSalles = $this->entityManager->getRepository(Order::class)->getTodayTotalPrice();

        return $this->json([
            'totalSalles' => $totalSalles,
        ]);
    }

    #[IsGranted('ROLE_ADMIN', message: 'You are not authorized to access this resource.')]
    #[Route('api/monthly-salles', name: 'monthly_total_price', methods: ['GET'])]
    public function getMonthlyTotalPrice(): Response
    {
        $totalSalles = $this->entityManager->getRepository(Order::class)->getMonthlyTotalPrice();

        return $this->json([
            'totalSalles' => $totalSalles,
        ]);
    }

    #[IsGranted('ROLE_ADMIN', message: 'You are not authorized to access this resource.')]
    #[Route('api/salles-bymonth', name: 'salles_by_month', methods: ['GET'])]
    public function getTotalPriceByMonth(): Response
    {
        $totalSalles = $this->entityManager->getRepository(Order::class)->getTotalPriceByMonth();

        return $this->json([
            'totalSalles' => $totalSalles,
        ]);
    }

    #[IsGranted('ROLE_ADMIN', message: 'You are not authorized to access this resource.')]
    #[Route('api/annual-salles', name: 'annual_total_price', methods: ['GET'])]
    public function getAnnualTotalPrice(): Response
    {
        $totalSalles = $this->entityManager->getRepository(Order::class)->getAnnualTotalPrice();

        return $this->json([
            'totalSalles' => $totalSalles,
        ]);
    }

    #[IsGranted('ROLE_ADMIN', message: 'You are not authorized to access this resource.')]
    #[Route('api/today-orders', name: 'today_orders', methods: ['GET'])]
    public function getTotalOrdersToday(): Response
    {
        $totalSalles = $this->entityManager->getRepository(Order::class)->getTotalOrdersToday();

        return $this->json([
            'totalOrders' => $totalSalles,
        ]);
    }

    #[IsGranted('ROLE_ADMIN', message: 'You are not authorized to access this resource.')]
    #[Route('api/today-products-sold', name: 'today_products_sold', methods: ['GET'])]
    public function getTotalProductsSoldToday(): Response
    {
        $ProductsSold = $this->entityManager->getRepository(Order::class)->getTotalProductsSoldToday();

        return $this->json([
            'productsSold' => $ProductsSold,
        ]);
    }

    // #[IsGranted('ROLE_ENTITYNAME', message: 'You are not authorized to access this resource.')]
    #[Route('api/order/last/{type}', name: 'last_order', methods: ['GET'])]
    public function getLastOrder($type): Response
    {
        $lastOrder = $this->entityManager->getRepository($type === 'on' ? Order::class : OfflineOrder::class)->findOneBy([], ['id' => 'DESC']);

        if ($lastOrder) {
            return $this->json([
                'id' => $lastOrder->getId(),
            ]);
        } else {
            return $this->json([
                'id' => 0,
            ]);
        }
    }

    #[Route('/api/order/{id}', name: 'get_order', methods: ['GET'])]
    // #[IsGranted('ROLE_USER')]
    public function getOrder(
        int $id,
        EntityManagerInterface $em
    ): JsonResponse {
        $order = $em->getRepository(Order::class)->find($id);

        if (!$order) {
            return new JsonResponse(['error' => 'Order not found'], 404);
        }

        // Verify user owns the order
        // if ($order->getUser() !== $this->getUser()) {
        //     return new JsonResponse(['error' => 'Unauthorized'], 403);
        // }

        return new JsonResponse([
            'id' => $order->getId(),
            'total' => $order->getPrice(),
            'currency' => 'EUR',
            // 'currency' => $order->getCurrency(),
            'items' => array_map(fn($item) => [
                'name' => $item->getProductName(),
                'quantity' => $item->getQuantity(),
                'price' => $item->getUnitPrice(),
            ], $order->getItems()->toArray()),
            'paymentStatus' => $order->getPaymentStatus(),
        ]);
    }
}
