<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\StatusesRepository;

final class StatusesController extends AbstractController
{
    #[Route('/api/statuses', name: 'api_get_statuses', methods: ['GET'])]
    public function getStatuses(StatusesRepository $statusesRepository): JsonResponse
    {
        $statuses = $statusesRepository->findAll();
        return $this->json(['statuses' => $statuses], Response::HTTP_OK, [], ['groups' => 'garden_plant']);
    }
}
