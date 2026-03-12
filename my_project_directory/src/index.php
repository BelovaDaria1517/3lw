<?php

require_once __DIR__ . '/../vendor/autoload.php';

use App\Entity\Post;
use App\Entity\Comment;


$post = new Post(
    "Как стать программистом в 2024 году",
    "Полное руководство для начинающих..."
);


$comments = [
    new Comment("Анна", "Отличная статья! Очень помогла", 150, true),     
    new Comment("Петр", "Спасибо за информацию", 45, true),                
    new Comment("Иван", "А где скачать?", 5, false),                       
    new Comment("Мария", "Лучшее руководство которое я читала", 210, true), 
    new Comment("Сергей", "Спам спам спам", 300, false),                   
    new Comment("Елена", "Вопрос по пункту 3", 12, true),                   
    new Comment("Дмитрий", "ВСЕМ ЧИТАТЬ!", 500, false),          
];

foreach ($comments as $comment) {
    $post->addComment($comment);
}


echo "======================================\n";
echo $post;
echo "=======================================\n\n";


echo "ТЕСТИРОВАНИЕ ФУНКЦИЙ ИЗ ВАРИАНТА 3\n";
echo "======================================\n";


echo "1. Есть ли комментарий с лайками > 100?\n";
if ($post->hasCommentWithLikesOver100()) {
    echo "ДА, есть комментарии с более чем 100 лайками\n";
    $viralComments = $post->getViralComments();
    echo "   Всего вирусных комментариев: " . count($viralComments) . "\n";
} else {
    echo "НЕТ, нет комментариев с более чем 100 лайками\n";
}
echo "\n";


echo "2. Есть ли одобренный комментарий с лайками > 100?\n";
if ($post->hasApprovedCommentWithLikesOver100()) {
    echo "ДА, есть одобренные комментарии с более чем 100 лайками\n";
    
   
    echo "\n   Одобренные вирусные комментарии:\n";
    foreach ($post->getComments() as $comment) {
        if ($comment->isApproved() && $comment->getLikes() > 100) {
            echo "   → " . $comment . "\n";
        }
    }
} else {
    echo "НЕТ, нет одобренных комментариев с более чем 100 лайками\n";
}
echo "========================================\n\n";

echo "ВСЕ КОММЕНТАРИИ:\n";
echo "========================================\n";
foreach ($post->getComments() as $index => $comment) {
    echo ($index + 1) . ". " . $comment . "\n";
}
echo "========================================\n\n";


$stats = $post->getCommentsStats();
echo "АНАЛИЗ РЕЗУЛЬТАТОВ:\n";
echo "========================================\n";
echo "Всего комментариев: {$stats['total']}\n";
echo "Одобренных комментариев: {$stats['approved']}\n";
echo "Вирусных комментариев (>100 лайков): {$stats['viral']}\n";
echo "Одобренных вирусных: {$stats['approved_viral']}\n";
echo "----------------------------------------\n";
echo "Результат функции 1 (есть >100 лайков): " . ($stats['has_viral'] ? ' ДА' : ' НЕТ') . "\n";
echo "Результат функции 2 (одобренные >100): " . ($stats['has_approved_viral'] ? 'ДА' : ' НЕТ') . "\n";
echo "========================================\n";