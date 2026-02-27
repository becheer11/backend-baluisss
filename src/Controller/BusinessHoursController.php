<?php

namespace App\Controller;

use App\Repository\BusinessHoursRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/business-hours')]
class BusinessHoursController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private BusinessHoursRepository $businessHoursRepository,
        private ValidatorInterface $validator
    ) {}

    #[Route('', name: 'api_business_hours_get', methods: ['GET'])]
    public function get(): JsonResponse
    {
        $hours = $this->businessHoursRepository->findOneBy(['isActive' => true]);
        
        if (!$hours) {
            return new JsonResponse([
                'openTime' => '09:00',
                'closeTime' => '17:00'
            ]);
        }

        return $this->json($hours);
    }

    #[Route('/{id}', name: 'api_business_hours_update', methods: ['PATCH'])]
    public function update(int $id, Request $request): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $hours = $this->businessHoursRepository->find($id);
        if (!$hours) {
            return new JsonResponse(['message' => 'Business hours record not found'], Response::HTTP_NOT_FOUND);
        }

        $data = $request->toArray();
        if (isset($data['openTime'])) {
            $hours->setOpenTime($data['openTime']);
        }
        if (isset($data['closeTime'])) {
            $hours->setCloseTime($data['closeTime']);
        }

        $errors = $this->validator->validate($hours);
        if (count($errors) > 0) {
            return new JsonResponse(['message' => 'Invalid time format'], Response::HTTP_BAD_REQUEST);
        }

        $this->entityManager->flush();

        return $this->json($hours);
    }
}
