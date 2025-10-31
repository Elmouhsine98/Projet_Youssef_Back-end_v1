<?php

namespace App\Controller;

use App\Entity\Olivraison;
use App\Entity\Order;
use App\Enum\OlivraisonStatus;
use App\Services\OlivraisonService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Contracts\HttpClient\Exception\ClientExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\ServerExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

class OlivraisonController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private OlivraisonService $olivraisonService
    ) {}

    //%------------------------------------------
    //% Authenticate and get token
    //%------------------------------------------
    #[Route('api/olivraison/login', name: 'olivraison_login', methods: ['GET'])]
    public function login(): JsonResponse
    {
        try {
            // Fait un appel simple pour tester l’authentification (ex: un ping ou un endpoint protégé)
            // $result = $this->olivraisonService->request('GET', 'auth/login'); // à adapter selon l’API
            $result = $this->olivraisonService->authenticate();

            return $this->json([
                'success' => true,
                'message' => 'Authentification réussie.',
                'data' => $result
            ]);
        } catch (ClientExceptionInterface | ServerExceptionInterface $e) {
            $originError = null;
            if (method_exists($e, 'getResponse')) {
                /** @var ResponseInterface $resp */
                $resp = $e->getResponse();
                $originError = $resp ? $resp->getContent(false) : null;
            }
            return $this->json([
                'success' => false,
                'message' => 'Erreur lors de l’authentification',
                'error' => $e->getMessage(),
                'origin_error' => $originError,
            ], 500);
        } catch (TransportExceptionInterface $e) {
            return $this->json([
                'success' => false,
                'message' => 'Erreur réseau lors de l’authentification',
                'error' => $e->getMessage(),
            ], 500);
        } catch (\Throwable $e) {
            return $this->json([
                'success' => false,
                'message' => 'Erreur lors de l’authentification',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    //%------------------------------------------
    //% Get only the Olivraison token
    //%------------------------------------------
    #[Route('/api/olivraison/token', name: 'olivraison_token', methods: ['GET'])]
    public function getToken(): JsonResponse
    {
        try {
            // Appel direct à l’authentification via le service
            $token = $this->olivraisonService->getToken(); // fonction qu'on va ajouter juste après

            return $this->json([
                'success' => true,
                'token' => $token,
            ]);
        } catch (ClientExceptionInterface | ServerExceptionInterface $e) {
            $originError = null;
            if (method_exists($e, 'getResponse')) {
                /** @var ResponseInterface $resp */
                $resp = $e->getResponse();
                $originError = $resp ? $resp->getContent(false) : null;
            }
            return $this->json([
                'success' => false,
                'message' => 'Erreur lors de la récupération du token',
                'error' => $e->getMessage(),
                'origin_error' => $originError,
            ], 500);
        } catch (TransportExceptionInterface $e) {
            return $this->json([
                'success' => false,
                'message' => 'Erreur réseau lors de la récupération du token',
                'error' => $e->getMessage(),
            ], 500);
        } catch (\Throwable $e) {
            return $this->json([
                'success' => false,
                'message' => 'Erreur lors de la récupération du token',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    //%-----------------------------------------------------
    //% Create a new package in Olivraison from an order
    //%-----------------------------------------------------
    #[Route('/api/olivraison/create-package-from-order/{id}', name: 'olivraison_create_package_from_order', methods: ['POST'])]
    public function createPackageFromOrder(int $id): JsonResponse
    {
        try {
            // 1. Récupérer la commande en base
            $order = $this->entityManager->getRepository(Order::class)->find($id);

            if (!$order) {
                return $this->json([
                    'success' => false,
                    'message' => "Commande avec l'id $id introuvable.",
                ], 404);
            }

            // 2. Construire le payload pour Olivraison
            $payload = [
                "price" => $order->getPrice(),
                "comment" => $order->getComment(),
                "description" => "Commande n°" . $order->getReference(),
                "inventory" => true,
                "name" => "Commande " . $order->getReference(),
                "destination" => [
                    "name" => $order->getDeliveryAddress()->getFullName(),
                    "phone" => $order->getDeliveryAddress()->getTelephone(),
                    "city" => $order->getDeliveryAddress()->getVille(),
                    "streetAddress" => $order->getDeliveryAddress()->getAddress(),
                ]
            ];

            // dd($payload);

            // 3. Appeler le service Olivraison
            $response = $this->olivraisonService->request('POST', 'package/new', [
                'json' => $payload,
            ]);

            // return $this->json([
            //     'success' => true,
            //     'message' => 'Colis créé avec succès via Olivraison.',
            //     'data' => $response,
            // ]);
            return new JsonResponse($response);
        } catch (ClientExceptionInterface | ServerExceptionInterface $e) {
            $originError = null;
            if (method_exists($e, 'getResponse')) {
                /** @var ResponseInterface $resp */
                $resp = $e->getResponse();
                $originError = $resp ? $resp->getContent(false) : null;
            }
            return $this->json([
                'success' => false,
                'message' => 'Erreur lors de la création du colis',
                'error' => $e->getMessage(),
                'origin_error' => $originError,
            ], 500);
        } catch (TransportExceptionInterface $e) {
            return $this->json([
                'success' => false,
                'message' => 'Erreur réseau lors de la création du colis',
                'error' => $e->getMessage(),
            ], 500);
        } catch (\Throwable $e) {
            return $this->json([
                'success' => false,
                'message' => 'Erreur lors de la création du colis',
                'error' => $e->getMessage(),
            ], 500);
        }
    }


    //%------------------------------------------
    //% Get the list of statuses
    //%------------------------------------------
    #[Route('/api/olivraison/status', name: 'olivraison_status_list', methods: ['GET'])]
    public function getStatusList(): JsonResponse
    {
        try {
            $statuses = $this->olivraisonService->request('GET', 'status_list');

            return $this->json([
                'success' => true,
                'data' => $statuses,
            ]);
        } catch (ClientExceptionInterface | ServerExceptionInterface $e) {
            $originError = null;
            if (method_exists($e, 'getResponse')) {
                /** @var ResponseInterface $resp */
                $resp = $e->getResponse();
                $originError = $resp ? $resp->getContent(false) : null;
            }
            return $this->json([
                'success' => false,
                'message' => 'Erreur lors de la récupération des statuts',
                'error' => $e->getMessage(),
                'origin_error' => $originError,
            ], 500);
        } catch (TransportExceptionInterface $e) {
            return $this->json([
                'success' => false,
                'message' => 'Erreur réseau lors de la récupération des statuts',
                'error' => $e->getMessage()
            ], 500);
        } catch (\Throwable $e) {
            return $this->json([
                'success' => false,
                'message' => 'Erreur lors de la récupération des statuts',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    //%------------------------------------------
    //% Get the list of statuses (v2)
    //%------------------------------------------
    #[Route('/api/olivraison/status/v2', name: 'olivraison_status_list_v2', methods: ['GET'])]
    public function getStatusListV2(): JsonResponse
    {
        try {
            $statuses = $this->olivraisonService->request('GET', 'status_list/v2');

            return $this->json([
                'success' => true,
                'data' => $statuses,
            ]);
        } catch (ClientExceptionInterface | ServerExceptionInterface $e) {
            $originError = null;
            if (method_exists($e, 'getResponse')) {
                /** @var ResponseInterface $resp */
                $resp = $e->getResponse();
                $originError = $resp ? $resp->getContent(false) : null;
            }
            return $this->json([
                'success' => false,
                'message' => 'Erreur lors de la récupération des statuts V2',
                'error' => $e->getMessage(),
                'origin_error' => $originError,
            ], 500);
        } catch (TransportExceptionInterface $e) {
            return $this->json([
                'success' => false,
                'message' => 'Erreur réseau lors de la récupération des statuts V2',
                'error' => $e->getMessage()
            ], 500);
        } catch (\Throwable $e) {
            return $this->json([
                'success' => false,
                'message' => 'Erreur lors de la récupération des statuts V2',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    //%------------------------------------------
    //% Get the list of cities
    //%------------------------------------------
    #[Route('/api/olivraison/cities', name: 'olivraison_cities', methods: ['GET'])]
    public function getCities(): JsonResponse
    {
        try {
            $cities = $this->olivraisonService->request('GET', 'cities');

            return $this->json([
                'success' => true,
                'data' => $cities,
            ]);
        } catch (ClientExceptionInterface | ServerExceptionInterface $e) {
            $originError = null;
            if (method_exists($e, 'getResponse')) {
                /** @var ResponseInterface $resp */
                $resp = $e->getResponse();
                $originError = $resp ? $resp->getContent(false) : null;
            }
            return $this->json([
                'success' => false,
                'message' => 'Erreur lors de la récupération des villes',
                'error' => $e->getMessage(),
                'origin_error' => $originError
            ], 500);
        } catch (TransportExceptionInterface $e) {
            return $this->json([
                'success' => false,
                'message' => 'Erreur réseau lors de la récupération des villes',
                'error' => $e->getMessage()
            ], 500);
        } catch (\Throwable $e) {
            return $this->json([
                'success' => false,
                'message' => 'Erreur lors de la récupération des villes',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    //%------------------------------------------
    //% Get the list of products
    //%------------------------------------------
    #[Route('/api/olivraison/products', name: 'olivraison_products', methods: ['GET'])]
    public function getProducts(): JsonResponse
    {
        try {
            $products = $this->olivraisonService->request('GET', 'products');

            return $this->json([
                'success' => true,
                'data' => $products,
            ]);
        } catch (ClientExceptionInterface | ServerExceptionInterface $e) {
            $originError = null;
            if (method_exists($e, 'getResponse')) {
                /** @var ResponseInterface $resp */
                $resp = $e->getResponse();
                $originError = $resp ? $resp->getContent(false) : null;
            }
            return $this->json([
                'success' => false,
                'message' => 'Erreur lors de la récupération des produits',
                'error' => $e->getMessage(),
                'origin_error' => $originError
            ], 500);
        } catch (TransportExceptionInterface $e) {
            return $this->json([
                'success' => false,
                'message' => 'Erreur réseau lors de la récupération des produits',
                'error' => $e->getMessage()
            ], 500);
        } catch (\Throwable $e) {
            return $this->json([
                'success' => false,
                'message' => 'Erreur lors de la récupération des produits',
                'error' => $e->getMessage()
            ], 500);
        }
    }


    //%------------------------------------------
    //% Create a package with status CONFIRMED
    //%------------------------------------------
    #[Route('/api/olivraison/package', name: 'olivraison_create_package', methods: ['POST'])]
    public function createPackage(Request $request): JsonResponse
    {
        try {
            $data = json_decode($request->getContent(), true);

            if (!$data) {
                return $this->json([
                    'success' => false,
                    'message' => 'Le contenu JSON est invalide.',
                ], 400);
            }

            $response = $this->olivraisonService->request('POST', 'package', [
                'json' => $data,
            ]);

            return $this->json([
                'success' => true,
                'message' => 'Colis créé avec le statut CONFIRMED',
                'data' => $response,
            ]);
        } catch (ClientExceptionInterface | ServerExceptionInterface $e) {
            $originError = null;
            if (method_exists($e, 'getResponse')) {
                /** @var ResponseInterface $resp */
                $resp = $e->getResponse();
                $originError = $resp ? $resp->getContent(false) : null;
            }
            return $this->json([
                'success' => false,
                'message' => 'Erreur lors de la création du colis',
                'error' => $e->getMessage(),
                'origin_error' => $originError,
            ], 500);
        } catch (TransportExceptionInterface $e) {
            return $this->json([
                'success' => false,
                'message' => 'Erreur réseau lors de la création du colis',
                'error' => $e->getMessage(),
            ], 500);
        } catch (\Throwable $e) {
            return $this->json([
                'success' => false,
                'message' => 'Erreur lors de la création du colis',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    //%------------------------------------------
    //% Create a package with status CREATED
    //%------------------------------------------
    #[Route('/api/olivraison/package/new', name: 'olivraison_create_package_new', methods: ['POST'])]
    public function createPackageNew(Request $request): JsonResponse
    {
        try {
            $data = json_decode($request->getContent(), true);

            if (!$data) {
                return $this->json([
                    'success' => false,
                    'message' => 'Le contenu JSON est invalide.',
                ], 400);
            }

            $response = $this->olivraisonService->request('POST', 'package/new', [
                'json' => $data,
            ]);

            return $this->json([
                'success' => true,
                'message' => 'Colis créé avec le statut CREATED',
                'data' => $response,
            ]);
        } catch (ClientExceptionInterface | ServerExceptionInterface $e) {
            // Try to get the original API error body
            $originError = null;
            if (method_exists($e, 'getResponse')) {
                /** @var ResponseInterface $resp */
                $resp = $e->getResponse();
                $originError = $resp ? $resp->getContent(false) : null;
            }

            return $this->json([
                'success' => false,
                'message' => 'Erreur lors de la création du colis (statut CREATED)',
                'error' => $e->getMessage(),
                'origin_error' => $originError,
            ], 500);
        } catch (TransportExceptionInterface $e) {
            return $this->json([
                'success' => false,
                'message' => 'Erreur réseau lors de la création du colis',
                'error' => $e->getMessage(),
            ], 500);
        } catch (\Throwable $e) {
            return $this->json([
                'success' => false,
                'message' => 'Erreur interne lors de la création du colis (statut CREATED)',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    //%------------------------------------------
    //% Get package details by trackingID
    //%------------------------------------------
    #[Route('/api/olivraison/package/{trackingID}', name: 'olivraison_package_details', methods: ['GET'])]
    public function getPackageDetails(string $trackingID): JsonResponse
    {
        try {
            $data = $this->olivraisonService->request('GET', 'package/' . $trackingID);

            return $this->json([
                'success' => true,
                'data' => $data,
            ]);
        } catch (ClientExceptionInterface | ServerExceptionInterface $e) {
            $originError = null;
            if (method_exists($e, 'getResponse')) {
                /** @var ResponseInterface $resp */
                $resp = $e->getResponse();
                $originError = $resp ? $resp->getContent(false) : null;
            }
            return $this->json([
                'success' => false,
                'message' => 'Erreur lors de la récupération du colis',
                'error' => $e->getMessage(),
                'origin_error' => $originError,
            ], 500);
        } catch (TransportExceptionInterface $e) {
            return $this->json([
                'success' => false,
                'message' => 'Erreur réseau lors de la récupération du colis',
                'error' => $e->getMessage(),
            ], 500);
        } catch (\Throwable $e) {
            return $this->json([
                'success' => false,
                'message' => 'Erreur lors de la récupération du colis',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    //%------------------------------------------
    //% Update package details by trackingID
    //%------------------------------------------
    #[Route('/api/olivraison/package/{trackingID}', name: 'olivraison_package_update', methods: ['PUT'])]
    public function updatePackage(Request $request, string $trackingID): JsonResponse
    {
        try {
            $body = json_decode($request->getContent(), true);

            if (!$body) {
                return $this->json(['success' => false, 'message' => 'Contenu JSON invalide'], 400);
            }

            $data = $this->olivraisonService->request('PUT', 'package/' . $trackingID, [
                'json' => $body,
            ]);

            return $this->json([
                'success' => true,
                'message' => 'Colis mis à jour avec succès',
                'data' => $data,
            ]);
        } catch (ClientExceptionInterface | ServerExceptionInterface $e) {
            $originError = null;
            if (method_exists($e, 'getResponse')) {
                /** @var ResponseInterface $resp */
                $resp = $e->getResponse();
                $originError = $resp ? $resp->getContent(false) : null;
            }
            return $this->json([
                'success' => false,
                'message' => 'Erreur lors de la mise à jour du colis',
                'error' => $e->getMessage(),
                'origin_error' => $originError,
            ], 500);
        } catch (TransportExceptionInterface $e) {
            return $this->json([
                'success' => false,
                'message' => 'Erreur réseau lors de la mise à jour du colis',
                'error' => $e->getMessage(),
            ], 500);
        } catch (\Throwable $e) {
            return $this->json([
                'success' => false,
                'message' => 'Erreur lors de la mise à jour du colis',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    //%------------------------------------------
    //% Delete package by trackingID
    //%------------------------------------------
    #[Route('/api/olivraison/package/{trackingID}', name: 'olivraison_package_delete', methods: ['DELETE'])]
    public function deletePackage(string $trackingID): JsonResponse
    {
        try {
            $data = $this->olivraisonService->request('DELETE', 'package/' . $trackingID);

            return $this->json([
                'success' => true,
                'message' => 'Colis supprimé avec succès',
                'data' => $data,
            ]);
        } catch (ClientExceptionInterface | ServerExceptionInterface $e) {
            // Try to extract the original error body from the response
            $originError = null;
            if (method_exists($e, 'getResponse')) {
                /** @var ResponseInterface $resp */
                $resp = $e->getResponse();
                $originError = $resp ? $resp->getContent(false) : null; // false = don’t throw again
            }

            return $this->json([
                'success' => false,
                'message' => 'Erreur lors de la suppression du colis',
                'error' => $e->getMessage(),
                'origin_error' => $originError, // raw error from API
            ], 500);
        } catch (TransportExceptionInterface $e) {
            return $this->json([
                'success' => false,
                'message' => 'Erreur réseau lors de la suppression du colis',
                'error' => $e->getMessage(),
            ], 500);
        } catch (\Throwable $e) {
            return $this->json([
                'success' => false,
                'message' => 'Erreur interne lors de la suppression du colis',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    //%------------------------------------------
    //% Update the status of a package
    //%------------------------------------------
    #[Route('/api/olivraison/package/status', name: 'olivraison_package_status_update', methods: ['POST'])]
    public function updatePackageStatus(Request $request): JsonResponse
    {
        try {
            $body = json_decode($request->getContent(), true);

            // if (!$body || !isset($body['trackingID'], $body['status'], $body['reportedTo'])) {
            //     return $this->json(['success' => false, 'message' => 'Données requises manquantes'], 400);
            // }

            $data = $this->olivraisonService->request('POST', 'package/status', [
                'json' => $body,
            ]);
            // dd($body);

            return $this->json([
                'success' => true,
                'message' => 'Statut du colis mis à jour',
                'data' => $data,
            ]);
        } catch (ClientExceptionInterface | ServerExceptionInterface $e) {
            $originError = null;
            if (method_exists($e, 'getResponse')) {
                /** @var ResponseInterface $resp */
                $resp = $e->getResponse();
                $originError = $resp ? $resp->getContent(false) : null;
            }
            return $this->json([
                'success' => false,
                'message' => 'Erreur lors de la mise à jour du statut',
                'error' => $e->getMessage(),
                'origin_error' => $originError,
            ], 500);
        } catch (TransportExceptionInterface $e) {
            return $this->json([
                'success' => false,
                'message' => 'Erreur réseau lors de la mise à jour du statut',
                'error' => $e->getMessage(),
            ], 500);
        } catch (\Throwable $e) {
            return $this->json([
                'success' => false,
                'message' => 'Erreur lors de la mise à jour du statut',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    //%------------------------------------------
    //% Update full package details
    //%------------------------------------------
    #[Route('/api/olivraison/package/update', name: 'olivraison_package_full_update', methods: ['POST'])]
    public function updateFullPackage(Request $request): JsonResponse
    {
        try {
            $data = json_decode($request->getContent(), true);

            if (!$data) {
                return $this->json([
                    'success' => false,
                    'message' => 'Le contenu JSON est invalide.',
                ], 400);
            }

            $response = $this->olivraisonService->request('POST', 'package/update', [
                'json' => $data,
            ]);

            return $this->json([
                'success' => true,
                'message' => 'Colis mis à jour avec succès (détails complets)',
                'data' => $response,
            ]);
        } catch (ClientExceptionInterface | ServerExceptionInterface $e) {
            $originError = null;
            if (method_exists($e, 'getResponse')) {
                /** @var ResponseInterface $resp */
                $resp = $e->getResponse();
                $originError = $resp ? $resp->getContent(false) : null;
            }
            return $this->json([
                'success' => false,
                'message' => 'Erreur lors de la mise à jour complète du colis',
                'error' => $e->getMessage(),
                'origin_error' => $originError,
            ], 500);
        } catch (TransportExceptionInterface $e) {
            return $this->json([
                'success' => false,
                'message' => 'Erreur réseau lors de la mise à jour complète du colis',
                'error' => $e->getMessage(),
            ], 500);
        } catch (\Throwable $e) {
            return $this->json([
                'success' => false,
                'message' => 'Erreur lors de la mise à jour complète du colis',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    //%------------------------------------------
    //% Update pickup status for multiple packages
    //%------------------------------------------
    #[Route('/api/olivraison/pickup', name: 'olivraison_pickup_packages', methods: ['POST'])]
    public function pickupPackages(Request $request): JsonResponse
    {
        try {
            $body = json_decode($request->getContent(), true);

            if (!isset($body['packages']) || !is_array($body['packages'])) {
                return $this->json([
                    'success' => false,
                    'message' => 'Le champ "packages" est requis et doit être un tableau.',
                ], 400);
            }

            $response = $this->olivraisonService->request('POST', 'pickup', [
                'json' => $body,
            ]);

            return $this->json([
                'success' => true,
                'message' => 'Statut pickup mis à jour pour les colis',
                'data' => $response,
            ]);
        } catch (ClientExceptionInterface | ServerExceptionInterface $e) {
            $originError = null;
            if (method_exists($e, 'getResponse')) {
                /** @var ResponseInterface $resp */
                $resp = $e->getResponse();
                $originError = $resp ? $resp->getContent(false) : null;
            }
            return $this->json([
                'success' => false,
                'message' => 'Erreur lors de la mise à jour du statut pickup',
                'error' => $e->getMessage(),
                'origin_error' => $originError,
            ], 500);
        } catch (TransportExceptionInterface $e) {
            return $this->json([
                'success' => false,
                'message' => 'Erreur réseau lors de la mise à jour du statut pickup',
                'error' => $e->getMessage(),
            ], 500);
        } catch (\Throwable $e) {
            return $this->json([
                'success' => false,
                'message' => 'Erreur lors de la mise à jour du statut pickup',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    //%------------------------------------------
    //% Webhook endpoint for Olivraison events
    //%------------------------------------------
    #[Route('api/webhook/olivraison', name: 'webhook_olivraison', methods: ['POST'])]
    public function handleWebhook(Request $request): JsonResponse
    {
        try {
            $content = json_decode($request->getContent(), true);

            if (!$content || !isset($content['payload'])) {
                return $this->json([
                    'success' => false,
                    'message' => 'Champ payload manquant ou invalide.',
                ], 400);
            }

            $payload = $content['payload'];

            $trackingId = $payload['order_id'] ?? null;
            $status = $payload['status'] ?? null;
            // $returnStatus = $payload['return_status'] ?? false;
            // $returnStatusDate = $payload['return_status_date'] ?? null;
            // $currentDriver = $payload['current_driver'] ?? [];

            if (!$trackingId || !$status) {
                return $this->json([
                    'success' => false,
                    'message' => 'order_id ou status manquant.',
                ], 400);
            }

            $olivraison = $this->entityManager->getRepository(Olivraison::class)
                ->findOneBy(['trackingId' => $trackingId]);

            if (!$olivraison) {
                return $this->json([
                    'success' => false,
                    'message' => "Aucune livraison trouvée avec le trackingID : $trackingId",
                ], 404);
            }

            // ✅ Statut
            try {
                $olivraison->setStatus(OlivraisonStatus::from($status));
            } catch (\ValueError) {
                return $this->json([
                    'success' => false,
                    'message' => "Statut '$status' invalide.",
                ], 400);
            }

            // ✅ Statut retour
            // if (method_exists($olivraison, 'setReturnStatus')) {
            //     $olivraison->setReturnStatus((bool) $returnStatus);
            // }

            // if ($returnStatusDate && method_exists($olivraison, 'setReturnStatusDate')) {
            //     try {
            //         $olivraison->setReturnStatusDate(new \DateTimeImmutable($returnStatusDate));
            //     } catch (\Exception $e) {
            //         return $this->json([
            //             'success' => false,
            //             'message' => 'Format de return_status_date invalide.',
            //         ], 400);
            //     }
            // }

            // ✅ Données du livreur
            // if (isset($currentDriver['name']) && method_exists($olivraison, 'setCurrentDriverName')) {
            //     $olivraison->setCurrentDriverName($currentDriver['name']);
            // }

            // if (isset($currentDriver['email']) && method_exists($olivraison, 'setCurrentDriverEmail')) {
            //     $olivraison->setCurrentDriverEmail($currentDriver['email']);
            // }

            // if (isset($currentDriver['phone']) && method_exists($olivraison, 'setCurrentDriverPhone')) {
            //     $olivraison->setCurrentDriverPhone($currentDriver['phone']);
            // }

            $this->entityManager->flush();

            return $this->json([
                'success' => true,
                'message' => 'Webhook traité avec succès.',
            ]);
        } catch (\Throwable $e) {
            return $this->json([
                'success' => false,
                'message' => 'Erreur Webhook',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
