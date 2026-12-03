<?php

declare(strict_types=1);

namespace Domain\Gif\Entity;

use Domain\Gif\ValueObject\GifId;

/**
 * Entidad de dominio: un GIF (obtenido del proveedor externo).
 *
 * Es independiente de GIPHY: el adapter de infraestructura traduce la
 * respuesta de la API a este objeto.
 */
final readonly class Gif
{
    public function __construct(
        public GifId $id,
        public string $title,
        public string $url,
        public ?string $previewUrl = null,
        public ?string $username = null,
        public ?int $width = null,
        public ?int $height = null,
    ) {}

    /**
     * @return array{id: string, title: string, url: string, preview_url: ?string, username: ?string, width: ?int, height: ?int}
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id->value,
            'title' => $this->title,
            'url' => $this->url,
            'preview_url' => $this->previewUrl,
            'username' => $this->username,
            'width' => $this->width,
            'height' => $this->height,
        ];
    }
}
