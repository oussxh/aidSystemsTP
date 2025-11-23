<?php
declare(strict_types=1);

class ScoringSystem {
    private $weights;
    private $mysqli;
    
    public function __construct() {
        require_once DIR . '/db.php';
        $this->mysqli = get_db_connection();
        $this->loadWeights();
    }
    
    private function loadWeights(): void {
        $result = $this->mysqli->query("SELECT * FROM scoring_weights ORDER BY id DESC LIMIT 1");
        if ($result && $result->num_rows > 0) {
            $this->weights = $result->fetch_assoc();
        } else {
            $this->weights = [
                'experience_weight' => 0.30,
                'education_weight' => 0.25,
                'english_weight' => 0.20,
                'criminal_weight' => 0.15,
                'age_weight' => 0.10
            ];
        }
    }
    
    public function calculateScore(array $applicant): float {
        $score = 0;
        
        // نقاط الخبرة
        $experienceScore = min($applicant['experience_years'] * 5, 100);
        $score += $experienceScore * $this->weights['experience_weight'];
        
        // نقاط التعليم
        $educationScores = [
            'High School' => 60,
            'Bachelor' => 75,
            'Master' => 85,
            'PhD' => 100
        ];
        $educationScore = $educationScores[$applicant['education_level']] ?? 0;
        $score += $educationScore * $this->weights['education_weight'];
        
        // نقاط الإنجليزية
        $englishScores = [
            'Poor' => 40,
            'Average' => 65,
            'Good' => 80,
            'Excellent' => 100
        ];
        $englishScore = $englishScores[$applicant['english_level']] ?? 0;
        $score += $englishScore * $this->weights['english_weight'];
        
        // نقاط السجل الجنائي
        $criminalScore = $applicant['criminal_record'] === 'No' ? 100 : 0;
        $score += $criminalScore * $this->weights['criminal_weight'];
        
        // نقاط العمر
        $age = $this->calculateAge($applicant['date_of_birth']);
        $ageScore = $this->calculateAgeScore($age);
        $score += $ageScore * $this->weights['age_weight'];
        
        return round($score, 2);
    }
    
    private function calculateAge(string $dateOfBirth): int {
        $birthDate = new DateTime($dateOfBirth);
        $today = new DateTime();
        return $today->diff($birthDate)->y;
    }
    
    private function calculateAgeScore(int $age): int {
        if ($age >= 25 && $age <= 35) return 100;
        if ($age >= 20 && $age <= 24) return 80;
        if ($age >= 36 && $age <= 45) return 70;
        if ($age >= 46 && $age <= 55) return 50;
        return 30;
    }
    
    public function updateWeights(array $newWeights): bool {
        $total = array_sum($newWeights);
        if (abs($total - 1.0) > 0.01) return false;
        
        $stmt = $this->mysqli->prepare("
            INSERT INTO scoring_weights 
            (experience_weight, education_weight, english_weight, criminal_weight, age_weight) 
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->bind_param('ddddd', 
            $newWeights['experience_weight'],
            $newWeights['education_weight'],
            $newWeights['english_weight'],
            $newWeights['criminal_weight'],
            $newWeights['age_weight']
        );
        return $stmt->execute();
    }
    
    public function getWeights(): array {
        return $this->weights;
    }
    
    public function getScoreColor(float $score): string {
        if ($score >= 80) return 'success';
        if ($score >= 60) return 'warning';
        return 'danger';
    }
}
?> 
