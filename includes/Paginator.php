<?php
/**
 * Paginator - Simple and efficient pagination helper
 */

class Paginator {
    private $currentPage;
    private $perPage;
    private $totalItems;
    private $totalPages;
    
    public function __construct($totalItems, $perPage = 20, $currentPage = 1) {
        $this->totalItems = max(0, (int)$totalItems);
        $this->perPage = max(1, (int)$perPage);
        $this->currentPage = max(1, (int)$currentPage);
        $this->totalPages = ceil($this->totalItems / $this->perPage);
        
        // Ensure current page doesn't exceed total pages
        if ($this->currentPage > $this->totalPages && $this->totalPages > 0) {
            $this->currentPage = $this->totalPages;
        }
    }
    
    /**
     * Get SQL LIMIT clause
     */
    public function getLimit() {
        return $this->perPage;
    }
    
    /**
     * Get SQL OFFSET clause
     */
    public function getOffset() {
        return ($this->currentPage - 1) * $this->perPage;
    }
    
    /**
     * Get pagination metadata
     */
    public function getMeta() {
        return [
            'current_page' => $this->currentPage,
            'per_page' => $this->perPage,
            'total_items' => $this->totalItems,
            'total_pages' => $this->totalPages,
            'from' => $this->totalItems > 0 ? $this->getOffset() + 1 : 0,
            'to' => min($this->getOffset() + $this->perPage, $this->totalItems),
            'has_prev' => $this->currentPage > 1,
            'has_next' => $this->currentPage < $this->totalPages
        ];
    }
    
    /**
     * Generate HTML pagination links
     */
    public function renderLinks($baseUrl, $cssClasses = []) {
        if ($this->totalPages <= 1) return '';
        
        $containerClass = $cssClasses['container'] ?? 'flex items-center justify-center gap-2 mt-6';
        $linkClass = $cssClasses['link'] ?? 'px-3 py-2 border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors';
        $activeClass = $cssClasses['active'] ?? 'px-3 py-2 bg-blue-600 text-white rounded-lg font-bold';
        $disabledClass = $cssClasses['disabled'] ?? 'px-3 py-2 border border-gray-300 rounded-lg text-gray-400 cursor-not-allowed';
        
        $html = '<div class="' . $containerClass . '">';
        
        // Previous button
        if ($this->currentPage > 1) {
            $prevUrl = $this->buildUrl($baseUrl, $this->currentPage - 1);
            $html .= '<a href="' . $prevUrl . '" class="' . $linkClass . '">← Previous</a>';
        } else {
            $html .= '<span class="' . $disabledClass . '">← Previous</span>';
        }
        
        // Page numbers
        $start = max(1, $this->currentPage - 2);
        $end = min($this->totalPages, $this->currentPage + 2);
        
        if ($start > 1) {
            $html .= '<a href="' . $this->buildUrl($baseUrl, 1) . '" class="' . $linkClass . '">1</a>';
            if ($start > 2) {
                $html .= '<span class="px-2">...</span>';
            }
        }
        
        for ($i = $start; $i <= $end; $i++) {
            if ($i == $this->currentPage) {
                $html .= '<span class="' . $activeClass . '">' . $i . '</span>';
            } else {
                $html .= '<a href="' . $this->buildUrl($baseUrl, $i) . '" class="' . $linkClass . '">' . $i . '</a>';
            }
        }
        
        if ($end < $this->totalPages) {
            if ($end < $this->totalPages - 1) {
                $html .= '<span class="px-2">...</span>';
            }
            $html .= '<a href="' . $this->buildUrl($baseUrl, $this->totalPages) . '" class="' . $linkClass . '">' . $this->totalPages . '</a>';
        }
        
        // Next button
        if ($this->currentPage < $this->totalPages) {
            $nextUrl = $this->buildUrl($baseUrl, $this->currentPage + 1);
            $html .= '<a href="' . $nextUrl . '" class="' . $linkClass . '">Next →</a>';
        } else {
            $html .= '<span class="' . $disabledClass . '">Next →</span>';
        }
        
        $html .= '</div>';
        
        return $html;
    }
    
    /**
     * Build URL with page parameter
     */
    private function buildUrl($baseUrl, $page) {
        $separator = strpos($baseUrl, '?') !== false ? '&' : '?';
        return $baseUrl . $separator . 'page=' . $page;
    }
}
