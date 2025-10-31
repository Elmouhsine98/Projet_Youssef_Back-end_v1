<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Services\GeolocationService;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;

class GeolocationController extends AbstractController
{
    private $geolocationService;

    public function __construct(GeolocationService $geolocationService)
    {
        $this->geolocationService = $geolocationService;
    }

    #[Route('api/getgeo', name: 'getgeo', methods: ['GET'])]
    public function lookup(Request $request): Response
    {
        $ip = $request->getClientIp();
        $countryInfo = $this->geolocationService->getCountryInfo($ip);

        if ($countryInfo) {
            return new Response(
                sprintf('Country Code: %s, Country Name: %s', $countryInfo['countryCode'], $countryInfo['countryName'])
            );
        }

        return new Response('Country information not found.');
    }

    #[Route('api/geoinfo', name: 'get_geo_info', methods: ['GET'])]
    public function geoInfo(Request $request): JsonResponse
    {
        $countryInfo = $this->geolocationService->lookup($request);

        if ($countryInfo) {
            return new JsonResponse($countryInfo);
        }

        return new JsonResponse(['error' => 'Country information not found.'], Response::HTTP_NOT_FOUND);
    }
}
