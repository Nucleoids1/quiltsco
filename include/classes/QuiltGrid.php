<?php

// A snapshot for one quilt and viewer. Only metadata is needed to render the grid.
final class QuiltGrid
{
    private array $tiles = [];
    private array $pending = [];
    private array $usernames = [];
    public array $artistCounts = [];
    public int $viewerPendingCount = 0;
    public ?array $viewerPending = null;
    private int $completed = 0;
    private int $seconds = 0;
    private int $artists = 0;
    private int $pendingCount;
    public bool $admin;

    public function __construct(public readonly array $quilt, public readonly int $viewerId, public readonly bool $imageOnly = false)
    {
        $id = $quilt['id'];
        $this->admin = !$imageOnly && (new \Databases\QuiltsPermissions())->hasActivePermissionByUserAndQuilt($viewerId, $id);
        $artists = [];
        foreach ((new \Databases\Tiles())->selectGridByQuilt($id, $imageOnly) as $tile) {
            $this->tiles[$tile['matrix_x']][$tile['matrix_y']] ??= $tile;
            if ($imageOnly) {
                continue;
            }
            $user = $tile['user_id'];
            $this->usernames[$user] ??= isset($tile['username']) ? capitalize($tile['username']) : 'System';
            $this->artistCounts[$user] = ($this->artistCounts[$user] ?? 0) + 1;
            if ($tile['visibility'] >= 0) {
                $this->completed++;
                $this->seconds += (int)$tile['seconds'];
                $artists[$user] = true;
            }
        }
        $this->artists = count($artists);

        $pending = (new \Databases\TilesPending())->selectGridByQuilt($id, $imageOnly);
        $this->pendingCount = count($pending);
        foreach ($pending as $row) {
            $this->pending[$row['matrix_x']][$row['matrix_y']] = $row;
            if ($imageOnly) {
                continue;
            }
            $user = $row['user_id'];
            $this->usernames[$user] ??= isset($row['username']) ? capitalize($row['username']) : 'System';
            if ($user == $viewerId) {
                $this->viewerPending ??= $row;
                $this->viewerPendingCount++;
            }
        }
    }

    public function statistics(): array
    {
        return [
            'completed' => $this->completed,
            'seconds' => $this->seconds,
            'artists' => $this->artists,
            'pending' => $this->pendingCount,
        ];
    }

    public function started(): bool
    {
        return $this->tiles || $this->pending;
    }

    public function tileAt(int $x, int $y): ?array
    {
        return $this->tiles[$x][$y] ?? null;
    }

    public function pendingAt(int $x, int $y): ?array
    {
        return $this->pending[$x][$y] ?? null;
    }

    public function username(int $userId): string
    {
        return $this->usernames[$userId];
    }
}
