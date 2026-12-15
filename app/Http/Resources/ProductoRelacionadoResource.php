<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductoRelacionadoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $isAdmin = $request->user('sanctum')?->hasRole('ADMIN') ?? false;

        return [
            'id' => $this->id,
            'nombre' => $this->nombre,
            'link' => $this->link,
            'titulo' => $this->titulo,
            'subtitulo' => $this->subtitulo,
            'stock' => $this->when($isAdmin, $this->stock),
            'precio' => $this->when($isAdmin, $this->precio),
            'seccion' => $this->seccion,
            'descripcion' => $this->descripcion,
            
            'imagenes' => ProductoImagenResource::collection(
                $this->imagenes->filter(function($img) {
                    
                    return $img->tipo === 'galeria'; 
                    
                })->values() 
            ),
        ];
    }
}
