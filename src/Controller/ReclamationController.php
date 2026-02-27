<?php

namespace App\Controller;

use App\Entity\Reclamation;
use App\Repository\ReclamationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/reclamations')]
class ReclamationController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private ReclamationRepository $reclamationRepository,
        private ValidatorInterface $validator
    ) {}

    #[Route('', name: 'api_reclamation_create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $data = $request->toArray();

        $reclamation = new Reclamation();
        $reclamation->setClientName($data['clientName'] ?? '');
        $reclamation->setPhone($data['phone'] ?? '');
        $reclamation->setSubject($data['subject'] ?? '');
        $reclamation->setMessage($data['message'] ?? '');

        $errors = $this->validator->validate($reclamation);
        if (count($errors) > 0) {
            $messages = [];
            foreach ($errors as $error) {
                $messages[$error->getPropertyPath()] = $error->getMessage();
            }
            return new JsonResponse(['errors' => $messages], Response::HTTP_BAD_REQUEST);
        }

        $this->entityManager->persist($reclamation);
        $this->entityManager->flush();

        return $this->json($reclamation, Response::HTTP_CREATED);
    }

    #[Route('', name: 'api_reclamation_list', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $status = $request->query->get('status');
        $page = (int) $request->query->get('page', 1);
        $limit = (int) $request->query->get('limit', 20);

        $filters = ['status' => $status];
        $reclamations = $this->reclamationRepository->findByFilters($filters, $page, $limit);

        return $this->json($reclamations);
    }

    #[Route('/{id}', name: 'api_reclamation_update', methods: ['PATCH'])]
    public function update(int $id, Request $request): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $reclamation = $this->reclamationRepository->find($id);
        if (!$reclamation) {
            return new JsonResponse(['message' => 'Reclamation not found'], Response::HTTP_NOT_FOUND);
        }

        $data = $request->toArray();
        if (isset($data['status'])) {
            $reclamation->setStatus($data['status']);
        }

        $errors = $this->validator->validate($reclamation);
        if (count($errors) > 0) {
            return new JsonResponse(['message' => 'Invalid status'], Response::HTTP_BAD_REQUEST);
        }

        $this->entityManager->flush();

        return $this->json($reclamation);
    }

    #[Route('/{id}', name: 'api_reclamation_delete', methods: ['DELETE'])]
    public function delete(int $id): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $reclamation = $this->reclamationRepository->find($id);
        if (!$reclamation) {
            return new JsonResponse(['message' => 'Reclamation not found'], Response::HTTP_NOT_FOUND);
        }

        $this->entityManager->remove($reclamation);
        $this->entityManager->flush();

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }
}
