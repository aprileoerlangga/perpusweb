<?php

namespace App\Traits;

use Illuminate\Http\Request;

trait DataTablesTrait
{
    /**
     * Apply search filter to DataTables query
     */
    protected function applySearchFilter($instance, Request $request, array $searchableColumns = [])
    {
        if ($request->get('search')['value']) {
            $searchValue = $request->get('search')['value'];

            $instance->where(function ($query) use ($searchValue, $searchableColumns) {
                foreach ($searchableColumns as $column) {
                    if (str_contains($column, '.')) {
                        // Handle relationship columns
                        [$relation, $field] = explode('.', $column);
                        $query->orWhereHas($relation, function ($q) use ($field, $searchValue) {
                            $q->whereRaw('LOWER(' . $field . ') LIKE LOWER(?)', ["%{$searchValue}%"]);
                        });
                    } else {
                        // Handle direct columns
                        $query->orWhereRaw('LOWER(' . $column . ') LIKE LOWER(?)', ["%{$searchValue}%"]);
                    }
                }
            });

            // Apply relevance ordering
            $this->applyRelevanceOrdering($instance, $searchValue, $searchableColumns);
        }
    }

    /**
     * Apply relevance ordering based on search term position
     */
    protected function applyRelevanceOrdering($instance, $searchValue, array $searchableColumns)
    {
        $orderCases = [];
        $priority = 1;

        foreach ($searchableColumns as $column) {
            if (!str_contains($column, '.')) { // Only for direct columns
                $orderCases[] = "WHEN LOWER({$column}) LIKE LOWER('{$searchValue}%') THEN {$priority}";
                $priority++;
                $orderCases[] = "WHEN LOWER({$column}) LIKE LOWER('%{$searchValue}%') THEN {$priority}";
                $priority++;
            }
        }

        if (!empty($orderCases)) {
            $orderQuery = "CASE " . implode(' ', $orderCases) . " ELSE {$priority} END";
            $instance->orderByRaw($orderQuery);
        }
    }

    /**
     * Get image column HTML for DataTables
     */
    protected function getImageColumn($model, $imageField = 'path', $altField = 'name', $size = '50px')
    {
        $imagePath = $model->$imageField ? '/storage/' . $model->$imageField : '/images/no-image.svg';
        $altText = $model->$altField ?? 'Image';

        return '<img src="' . $imagePath . '" alt="' . $altText . '"
                class="img-thumbnail"
                style="width: ' . $size . '; height: ' . $size . '; object-fit: cover;"
                onerror="this.src=\'/images/no-image.svg\'">';
    }

    /**
     * Get badge column HTML for DataTables
     */
    protected function getBadgeColumn($text, $type = 'secondary')
    {
        return '<span class="badge bg-' . $type . '">' . $text . '</span>';
    }

    /**
     * Get status badge with conditional styling
     */
    protected function getStatusBadge($status, array $statusClasses = [])
    {
        $defaultClasses = [
            'AKTIF' => 'success',
            'TIDAK_AKTIF' => 'danger',
            'PENDING' => 'warning',
            'DIPINJAM' => 'warning',
            'DIKEMBALIKAN' => 'success',
            'DITOLAK' => 'danger',
            'TERLAMBAT' => 'danger',
        ];

        $classes = array_merge($defaultClasses, $statusClasses);
        $badgeClass = $classes[$status] ?? 'secondary';

        return $this->getBadgeColumn($status, $badgeClass);
    }

    /**
     * Get action buttons for DataTables
     */
    protected function getActionButtons(array $buttons)
    {
        $html = '<div class="btn-group btn-group-sm">';

        foreach ($buttons as $button) {
            $class = $button['class'] ?? 'btn-outline-primary';
            $onclick = $button['onclick'] ?? '';
            $title = $button['title'] ?? '';
            $icon = $button['icon'] ?? '';
            $id = $button['id'] ?? '';

            $html .= '<button class="btn ' . $class . '" ';
            if ($onclick) $html .= 'onclick="' . $onclick . '" ';
            if ($title) $html .= 'title="' . $title . '" ';
            if ($id) $html .= 'data-id="' . $id . '" ';
            $html .= '>';
            if ($icon) $html .= '<i class="' . $icon . '"></i>';
            $html .= '</button>';
        }

        $html .= '</div>';
        return $html;
    }

    /**
     * Apply additional filters from request
     */
    protected function applyAdditionalFilters($instance, Request $request, array $filterableFields = [])
    {
        foreach ($filterableFields as $field => $queryParam) {
            if ($request->has($queryParam) && $request->get($queryParam)) {
                $value = $request->get($queryParam);

                if (str_contains($field, '.')) {
                    // Handle relationship filters
                    [$relation, $relationField] = explode('.', $field);
                    $instance->whereHas($relation, function ($q) use ($relationField, $value) {
                        $q->where($relationField, $value);
                    });
                } else {
                    // Handle direct field filters
                    $instance->where($field, $value);
                }
            }
        }
    }

    /**
     * Get user role-based view type
     */
    protected function getUserViewType(Request $request)
    {
        $requestedView = $request->get('view', 'default');
        $user = $request->user();

        // Override view based on user role if not explicitly requested
        if ($requestedView === 'default') {
            return $user->hasRole('admin') ? 'admin' : 'member';
        }

        // Validate requested view against user permissions
        if ($requestedView === 'admin' && !$user->hasRole('admin')) {
            return 'member';
        }

        return $requestedView;
    }
}
