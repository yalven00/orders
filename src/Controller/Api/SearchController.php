<?php

namespace App\Controller\Api;

use App\Service\ManticoreSearchService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/api/v1')]
class SearchController extends AbstractController
{
    #[Route('/search', name: 'api_search', methods: ['GET'])]
    public function search(Request $request, ManticoreSearchService $searchService): JsonResponse
    {
        $query = $request->query->get('q');
        $page = max(1, (int) $request->query->get('page', 1));
        $perPage = max(1, min(50, (int) $request->query->get('per_page', 15)));

        if (!$query || strlen($query) < 2) {
            return $this->json([
                'error' => 'Search query must be at least 2 characters long'
            ], 400);
        }

        $results = $searchService->search($query, $page, $perPage);

        return $this->json($results);
    }
}