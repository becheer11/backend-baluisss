<?php

namespace App\Controller;

use App\Repository\DisabledDateRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;

class DisabledDateController extends AbstractController
{
    public function __construct(
        private DisabledDateRepository $disabledDateRepository
    ) {}

    #[Route('/api/rdv/disabled-dates/{serviceType}', name: 'api_rdv_disabled_dates', methods: ['GET'])]
    public function getDatesByServiceType(string $serviceType): JsonResponse
    {
        $serviceType = urldecode($serviceType);
        $dates = $this->disabledDateRepository->findDatesByServiceType($serviceType);
        
        return new JsonResponse($dates);
    }
}
