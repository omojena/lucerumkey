<?php

namespace App\Traits;

use Illuminate\Http\Request;

trait PaginationTrait
{
    /**
     * Get pagination parameters from request
     *
     * @param Request $request
     * @return array
     */
    protected function getPaginationParams(Request $request): array
    {
        return [
            'per_page' => $request->get('per_page', 15),
            'page' => $request->get('page', 1)
        ];
    }

    /**
     * Validate pagination parameters
     *
     * @param Request $request
     * @return array
     */
    protected function validatePaginationParams(Request $request): array
    {
        $request->validate([
            'per_page' => 'nullable|integer|min:1|max:100',
            'page' => 'nullable|integer|min:1'
        ]);

        return $this->getPaginationParams($request);
    }

    /**
     * Get default pagination parameters
     *
     * @return array
     */
    protected function getDefaultPaginationParams(): array
    {
        return [
            'per_page' => 15,
            'page' => 1
        ];
    }
} 