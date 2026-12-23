<?php

namespace App\Services\JobSources;

use App\DTOs\JobPostingDTO;
use App\Enums\JobCategory;

class JobFilter
{
    /**
     * @return array{score: int, category: JobCategory}|null
     */
    public function evaluate(JobPostingDTO $dto): ?array
    {
        $titleLower = mb_strtolower($dto->title);
        $fullText = mb_strtolower(implode(' ', [
            $dto->title,
            $dto->location ?? '',
            $dto->description,
        ]));

        $weights = config('jobradar.weights', []);

        foreach ($weights['hard_exclude'] ?? [] as $excluded) {
            if (str_contains($fullText, mb_strtolower($excluded))) {
                return null;
            }
        }

        $teachingKeywords = array_merge([
            'docente' => 45,
            'profesor' => 45,
            'instructor' => 40,
            'capacitador' => 35,
            'tutor' => 35,
        ], $weights['teaching_keywords'] ?? []);

        $teachingScore = 0;
        foreach ($teachingKeywords as $keyword => $points) {
            if (str_contains($titleLower, mb_strtolower($keyword))) {
                $teachingScore += $points;
            }
        }

        $titleKeywords = array_merge([
            'desarrollador' => 45,
            'programador' => 45,
            'full stack' => 50,
            'fullstack' => 50,
            'frontend' => 40,
            'backend' => 40,
            'software' => 35,
            'sistemas' => 35,
            'soporte' => 25,
            'qa' => 35,
            'engineer' => 35,
            'arquitectura' => 30,
            'seguridad de la información' => 30,
            'analista' => 25,
            'técnico' => 20,
            'pasante' => 20,
        ], $weights['title_keywords'] ?? []);

        $fullstackScore = 0;
        foreach ($titleKeywords as $keyword => $points) {
            if (str_contains($titleLower, mb_strtolower($keyword))) {
                $fullstackScore += $points;
            }
        }

        $category = $teachingScore > $fullstackScore
            ? JobCategory::Teaching
            : JobCategory::Fullstack;

        $score = max($teachingScore, $fullstackScore);

        foreach ($weights['seniority_bonus'] ?? [] as $keyword => $points) {
            if (str_contains($fullText, mb_strtolower($keyword))) {
                $score += $points;
                break;
            }
        }

        if ($dto->remote) {
            $score += 15;
        }

        $locationBonus = array_merge([
            'ecuador' => 20,
            'quito' => 15,
            'guayaquil' => 15,
            'cuenca' => 15,
        ], $weights['location_bonus'] ?? []);

        foreach ($locationBonus as $keyword => $points) {
            if (str_contains($fullText, mb_strtolower($keyword))) {
                $score += $points;
                break;
            }
        }

        // Si viene de Computrabajo Ecuador y aún no sumó bono de ubicación, le damos base
        if ($dto->source === 'computrabajo' && $score > 0 && ! str_contains($fullText, 'ecuador')) {
            $score += 15;
        }

        foreach ($weights['penalties'] ?? [] as $keyword => $penalty) {
            if (str_contains($titleLower, mb_strtolower($keyword))) {
                $score += $penalty;
            }
        }

        $score = max(0, min(100, $score));

        $minScore = min((int) config('jobradar.min_score', 40), 25);

        if ($score < $minScore) {
            return null;
        }

        return [
            'score' => $score,
            'category' => $category,
        ];
    }
}
