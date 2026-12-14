<?php
declare(strict_types=1);

namespace App\Domain\Location;

class Location
{
    private function __construct(
        private readonly int $id,
        private readonly string $room,
        private readonly string $wall,
        private readonly int $shelf,
        private readonly int $section
    ){}
    public static function reconstitute(
        int $id,
        string $room,
        string $wall,
        int $shelf,
        int $section
    ): self{
        return new self($id, $room, $wall, $shelf, $section);
    }
    public function id(): int{
        return $this->id;
    }
    public function room(): string{
        return $this->room;
    }
    public function wall(): string{
        return $this->wall;
    }
    public function shelf(): int{
        return $this->shelf;
    }
    public function section(): int{
        return $this->section;
    }
    public function roomLabel(): string{
        return match($this->room){
            'YM' => 'YM',
            'MS' => 'MS',
            'OG' => 'OG',
            'K' => 'K',
            'WORK' => 'WORK',
            default => $this->room
        };
    }
    public function wallLabel(): string{
        return match($this->wall){
            'N' => 'N',
            'E' => 'E',
            'S' => 'S',
            'W' => 'W',
            default => $this->wall
        };
    }
    public function label(): string{
        $parts = [$this->roomLabel(), $this->wallLabel()];

        if($this->shelf > 0){
            $parts[] = $this->shelf;
        }
        if($this->section > 0){
            $parts[] = $this->section;
        }
        return implode(' . ', $parts);
    }
}