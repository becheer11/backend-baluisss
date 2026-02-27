<?php

namespace App\Controller;

use App\Entity\DisabledDate;
use App\Entity\RDV;
use App\Repository\DisabledDateRepository;
use App\Repository\RdvRepository;
use App\Service\FileUploadService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/rdv')]
class RdvController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private RdvRepository $rdvRepository,
        private DisabledDateRepository $disabledDateRepository,
        private FileUploadService $fileUploadService,
        private ValidatorInterface $validator
    ) {}

    #[Route('', name: 'api_rdv_create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $data = $request->request->all();
        $files = $request->files->get('images', []);

        $rdv = new RDV();
        $rdv->setFirstName($data['firstName'] ?? '');
        $rdv->setLastName($data['lastName'] ?? '');
        $rdv->setPhone($data['phone'] ?? '');
        $rdv->setMatricule($data['matricule'] ?? '');
        $rdv->setCarModel($data['carModel'] ?? '');
        $rdv->setMotorType($data['motorType'] ?? '');
        $rdv->setServiceType($data['serviceType'] ?? '');
        $rdv->setDescription($data['description'] ?? null);

        if (!empty($data['appointmentDate'])) {
            try {
                $date = new \DateTime($data['appointmentDate']);
                $rdv->setAppointmentDate($date);
                
                if ($date < new \DateTime()) {
                    return new JsonResponse(['message' => 'Appointment date must be in the future.'], Response::HTTP_BAD_REQUEST);
                }
            } catch (\Exception $e) {
                return new JsonResponse(['message' => 'Invalid date format.'], Response::HTTP_BAD_REQUEST);
            }
        }

        $errors = $this->validator->validate($rdv);
        if (count($errors) > 0) {
            $messages = [];
            foreach ($errors as $error) {
                $messages[$error->getPropertyPath()] = $error->getMessage();
            }
            return new JsonResponse(['errors' => $messages], Response::HTTP_BAD_REQUEST);
        }

        // Conflict check
        if ($rdv->getAppointmentDate()) {
            if (in_array($rdv->getServiceType(), ['Fast Service', 'Diagnostics'])) {
                $conflict = $this->rdvRepository->findConflictingSlot($rdv->getServiceType(), $rdv->getAppointmentDate());
                if ($conflict) {
                    return new JsonResponse(['message' => 'This time slot is already booked'], Response::HTTP_CONFLICT);
                }
            } elseif ($rdv->getServiceType() === 'Engine Replacement') {
                $blocked = $this->disabledDateRepository->findOneBy([
                    'date' => $rdv->getAppointmentDate(),
                    'serviceType' => 'Engine Replacement'
                ]);
                if ($blocked) {
                    return new JsonResponse(['message' => 'This date is blocked'], Response::HTTP_CONFLICT);
                }
            }
        }

        // Handle File Upload
        if (!empty($files)) {
            try {
                $this->fileUploadService->validateFiles($files);
                $imageUrls = $this->fileUploadService->uploadMultiple($files);
                $rdv->setImages($imageUrls);
            } catch (\InvalidArgumentException $e) {
                return new JsonResponse(['message' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
            }
        }

        $this->entityManager->persist($rdv);
        $this->entityManager->flush();

        return $this->json($rdv, Response::HTTP_CREATED);
    }

    #[Route('/{id}/confirm', name: 'api_rdv_confirm', methods: ['PATCH'])]
    public function confirm(int $id): JsonResponse
    {
        $rdv = $this->rdvRepository->find($id);
        if (!$rdv) {
            return new JsonResponse(['message' => 'RDV not found'], Response::HTTP_NOT_FOUND);
        }

        if ($rdv->getStatus() === 'confirmed') {
            return new JsonResponse(['message' => 'Already confirmed'], Response::HTTP_BAD_REQUEST);
        }

        $rdv->setStatus('confirmed');
        $disabledDates = [];

        if ($rdv->getServiceType() === 'Engine Replacement') {
            $baseDate = \DateTime::createFromInterface($rdv->getAppointmentDate());
            for ($i = 0; $i < 3; $i++) {
                $dateToBlock = clone $baseDate;
                $dateToBlock->modify("+$i day");
                $dateStr = $dateToBlock->format('Y-m-d');
                $disabledDates[] = $dateStr;

                $blockedEntity = new DisabledDate();
                $blockedEntity->setDate($dateToBlock);
                $blockedEntity->setServiceType('Engine Replacement');
                $blockedEntity->setRdv($rdv);
                $this->entityManager->persist($blockedEntity);
            }
        } else if (in_array($rdv->getServiceType(), ['Fast Service', 'Diagnostics'])) {
            $dateStr = $rdv->getAppointmentDate()->format('Y-m-d');
            $disabledDates[] = $dateStr;

            $blockedEntity = new DisabledDate();
            $blockedEntity->setDate($rdv->getAppointmentDate());
            $blockedEntity->setServiceType($rdv->getServiceType());
            $blockedEntity->setRdv($rdv);
            $this->entityManager->persist($blockedEntity);
        }

        $rdv->setDisabledDates($disabledDates);
        $this->entityManager->flush();

        return $this->json($rdv);
    }

    #[Route('/{id}/cancel', name: 'api_rdv_cancel', methods: ['PATCH'])]
    public function cancel(int $id): JsonResponse
    {
        $rdv = $this->rdvRepository->find($id);
        if (!$rdv) {
            return new JsonResponse(['message' => 'RDV not found'], Response::HTTP_NOT_FOUND);
        }

        if ($rdv->getStatus() === 'cancelled') {
            return new JsonResponse(['message' => 'Already cancelled'], Response::HTTP_BAD_REQUEST);
        }

        $rdv->setStatus('cancelled');
        $this->disabledDateRepository->deleteByRdv($rdv);
        $rdv->setDisabledDates([]);
        
        $this->entityManager->flush();

        return $this->json($rdv);
    }
}
