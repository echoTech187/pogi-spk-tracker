<?php

namespace App\Application\DTOs;

readonly class DashboardSummaryDto
{
    /**
     * @param array<int, array{name: string, total: int, complete: int, pct: int}> $lowestProvinces
     * @param array<int, array{name: string, total: int, complete: int, pct: int}> $highestProvinces
     * @param array<int, array{id: string, name: string, doctors: int, complete: int, incomplete: int, completionRate: float}> $provincesData
     * @param array<int, array{name: string, doctors: int, completionRate: float}> $topProvinces
     * @param array<int, array{id: string, name: string, count: int}> $scopeOptions
     * @param array<int, array{actor: string, action: string, details: string, timestamp: string, category: string}> $recentActivities
     */
    public function __construct(
        public int $totalDoctors,
        public int $avgProgressPct,
        public int $completeCount,
        public int $incompleteCount,
        public int $pendingCount,
        public float $avgPelayananPct,
        public float $avgPengabdianPct,
        public float $avgPembelajaranPct,
        public float $avgAccumulationPct,
        public array $lowestProvinces,
        public array $highestProvinces,
        public array $provincesData,
        public array $topProvinces,
        public array $scopeOptions,
        public array $recentActivities,
        public string $activeScope = 'all',
        public string $activeScopeLabel = 'Semua Wilayah Nasional',
        public bool $isFromLiveDatabase = true,
        public float $targetPelayanan = 96.0,
        public float $targetPengabdian = 3.2,
        public float $targetPembelajaran = 32.0,
        public float $targetTotal = 160.0,
        public float $targetFleksibilitas = 0.0,
        public float $avgFleksibilitasPct = 0.0,
        public float $avgTotalSkp = 0.0,
        public float $sumTotalSkp = 0.0,
        public float $avgPelayananSkp = 0.0,
        public float $avgPengabdianSkp = 0.0,
        public float $avgPembelajaranSkp = 0.0,
        public int $activeAccountsCount = 0,
        public int $inactiveAccountsCount = 0,
        public int $blockAccountsCount = 0,
        public int $branchesCount = 0,
        public int $institutionsCount = 0,
        public array $cycleYearCounts = [],
        public array $progressDistribution = [],
        public array $topBranchesPreview = [],
        public array $topInstitutionsPreview = [],
        public array $incompleteTriage = [],
        public array $completeDoctorsList = [],
        public array $incompleteDoctorsList = [],
        public string $syncedAt = '',
    ) {}

    public function completePercentage(): int
    {
        return $this->totalDoctors > 0 ? (int) round(($this->completeCount / $this->totalDoctors) * 100) : 0;
    }

    public function incompletePercentage(): int
    {
        return $this->totalDoctors > 0 ? (int) round(($this->incompleteCount / $this->totalDoctors) * 100) : 0;
    }

    public function toArray(): array
    {
        return [
            'totalDoctors' => $this->totalDoctors,
            'avgProgressPct' => $this->avgProgressPct,
            'completeCount' => $this->completeCount,
            'incompleteCount' => $this->incompleteCount,
            'pendingCount' => $this->pendingCount,
            'completePct' => $this->completePercentage(),
            'incompletePct' => $this->incompletePercentage(),
            'avgPelayananPct' => $this->avgPelayananPct,
            'avgPengabdianPct' => $this->avgPengabdianPct,
            'avgPembelajaranPct' => $this->avgPembelajaranPct,
            'avgAccumulationPct' => $this->avgAccumulationPct,
            'lowestProvinces' => $this->lowestProvinces,
            'highestProvinces' => $this->highestProvinces,
            'provincesData' => $this->provincesData,
            'topProvinces' => $this->topProvinces,
            'scopeOptions' => $this->scopeOptions,
            'recentActivities' => $this->recentActivities,
            'activeScope' => $this->activeScope,
            'activeScopeLabel' => $this->activeScopeLabel,
            'isFromLiveDatabase' => $this->isFromLiveDatabase,
            'targetPelayanan' => $this->targetPelayanan,
            'targetPengabdian' => $this->targetPengabdian,
            'targetPembelajaran' => $this->targetPembelajaran,
            'targetTotal' => $this->targetTotal,
            'targetFleksibilitas' => $this->targetFleksibilitas,
            'avgFleksibilitasPct' => $this->avgFleksibilitasPct,
            'avgTotalSkp' => $this->avgTotalSkp,
            'sumTotalSkp' => $this->sumTotalSkp,
            'avgPelayananSkp' => $this->avgPelayananSkp,
            'avgPengabdianSkp' => $this->avgPengabdianSkp,
            'avgPembelajaranSkp' => $this->avgPembelajaranSkp,
            'activeAccountsCount' => $this->activeAccountsCount,
            'inactiveAccountsCount' => $this->inactiveAccountsCount,
            'blockAccountsCount' => $this->blockAccountsCount,
            'branchesCount' => $this->branchesCount,
            'institutionsCount' => $this->institutionsCount,
            'cycleYearCounts' => $this->cycleYearCounts,
            'progressDistribution' => $this->progressDistribution,
            'topBranchesPreview' => $this->topBranchesPreview,
            'topInstitutionsPreview' => $this->topInstitutionsPreview,
            'incompleteTriage' => $this->incompleteTriage,
            'completeDoctorsList' => $this->completeDoctorsList,
            'incompleteDoctorsList' => $this->incompleteDoctorsList,
            'syncedAt' => $this->syncedAt,
        ];
    }
}
