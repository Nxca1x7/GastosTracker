<?php
function getCategoryColor($category_name) {
    $name = strtolower(trim($category_name));
    
    // Map categories to specific colors
    if (strpos($name, 'food') !== false || strpos($name, 'grocery') !== false || strpos($name, 'coffee') !== false || strpos($name, 'restaurant') !== false || strpos($name, 'gym') !== false) {
        return '#f97316'; // Orange
    } 
    elseif (strpos($name, 'bill') !== false || strpos($name, 'rent') !== false || strpos($name, 'utilit') !== false) {
        return '#3b82f6'; // Blue
    } 
    elseif (strpos($name, 'transport') !== false || strpos($name, 'car') !== false || strpos($name, 'gas') !== false || strpos($name, 'ride') !== false) {
        return '#10b981'; // Green
    } 
    elseif (strpos($name, 'shop') !== false || strpos($name, 'cloth') !== false || strpos($name, 'pet') !== false) {
        return '#a78bfa'; // Light Purple
    } 
    elseif (strpos($name, 'health') !== false || strpos($name, 'medical') !== false || strpos($name, 'pharm') !== false) {
        return '#ef4444'; // Red
    } 
    elseif (strpos($name, 'educ') !== false || strpos($name, 'school') !== false || strpos($name, 'book') !== false) {
        return '#ec4899'; // Pink
    } 
    elseif (strpos($name, 'entertain') !== false || strpos($name, 'movie') !== false || strpos($name, 'game') !== false) {
        return '#eab308'; // Yellow
    }
    
    return '#7c3aed'; // Default Purple (for custom categories)
}

function getCategoryIcon($category_name) {
    $name = strtolower(trim($category_name));
    if (strpos($name, 'food') !== false || strpos($name, 'grocery') !== false || strpos($name, 'coffee') !== false || strpos($name, 'restaurant') !== false) return 'utensils';
    if (strpos($name, 'bill') !== false || strpos($name, 'rent') !== false || strpos($name, 'utilit') !== false) return 'zap';
    if (strpos($name, 'transport') !== false || strpos($name, 'car') !== false || strpos($name, 'gas') !== false || strpos($name, 'ride') !== false) return 'car';
    if (strpos($name, 'shop') !== false || strpos($name, 'cloth') !== false || strpos($name, 'pet') !== false) return 'shopping-bag';
    if (strpos($name, 'health') !== false || strpos($name, 'medical') !== false || strpos($name, 'pharm') !== false) return 'activity';
    if (strpos($name, 'educ') !== false || strpos($name, 'school') !== false || strpos($name, 'book') !== false) return 'book';
    if (strpos($name, 'entertain') !== false || strpos($name, 'movie') !== false || strpos($name, 'game') !== false) return 'film';
    return 'folder';
}
?>