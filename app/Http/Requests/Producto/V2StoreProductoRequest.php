<?php

namespace App\Http\Requests\Producto;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Log;

class V2StoreProductoRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    protected function failedValidation(Validator $validator): void
    {
        Log::error('V2StoreProductoRequest validation failed', [
            'errors' => $validator->errors()->toArray(),
            'input' => $this->all()
        ]);

        throw new HttpResponseException(
            response()->json([
                'success' => false,
                'errors' => $validator->errors(),
                'message' => 'Validation failed'
            ], 422)
        );
    }

    /**
     * Convert values before validation.
     */
    protected function prepareForValidation()
    {
        $style = $this->input('detalle_titulo_estilo')
            ?? $this->input('titulo_detalle_estilo')
            ?? $this->input('title_style');

        if (is_string($style)) {
            $style = str_replace(['+', ' '], '_', mb_strtolower(trim($style)));
        }

        $this->merge([
            'detalle_titulo_tamano' => $this->input('detalle_titulo_tamano')
                ?? $this->input('titulo_detalle_tamano')
                ?? $this->input('title_size'),
            'detalle_titulo_color' => $this->input('detalle_titulo_color')
                ?? $this->input('titulo_detalle_color')
                ?? $this->input('title_color'),
            'detalle_titulo_estilo' => $style,
        ]);

        if ($this->has('relacionados') && is_array($this->relacionados)) {
            $this->merge([
                'relacionados' => array_map('intval', $this->relacionados)
            ]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'titulo' => "required|string|max:255",
            'nombre' => "required|string|max:255|unique:productos,nombre",
            'porque_elegirnos' => "required|string|max:3500",
            'link' => 'required|string|unique:productos,link|max:255',
            'subtitulo' => "nullable|string|max:255",
            'detalle_titulo_tamano' => 'nullable|integer|min:8|max:200',
            'detalle_titulo_color' => ['nullable', 'string', 'regex:/^#([A-Fa-f0-9]{3}|[A-Fa-f0-9]{6})$/'],
            'detalle_titulo_estilo' => 'nullable|string|in:normal,negrita,cursiva,negrita_cursiva,subrayado',
            'stock' => "nullable|integer|max:1000|min:0",
            'precio' => "nullable|numeric|max:100000|min:0.01",
            'seccion' => "nullable|string|max:255",
            'descripcion' => "nullable|string|max:65535",

            // Etiquetas SEO
            'meta_titulo' => 'nullable|string|min:10|max:70',
            'meta_descripcion' => 'nullable|string|min:40|max:200',
            'keywords' => "string|max:65535",

            // Especificaciones
            'especificaciones' => "string|max:65535",

            // Dimensiones
            'dimensiones' => 'array',
            'dimensiones.alto' => "nullable|numeric|min:0",
            'dimensiones.largo' => "nullable|numeric|min:0",
            'dimensiones.ancho' => "nullable|numeric|min:0",

            // Imágenes y textos_alt
            'imagenes' => "array|min:1|max:10",
            'imagenes.*' => "file|image|mimes:jpg,jpeg,png,webp|max:3048",
            'textos_alt' => "array|min:1|max:10",
            'textos_alt.*' => "string|max:255",
            'titulos' => "nullable|array",
            'titulos.*' => "nullable|string|max:255",

            // Imagen popup
            'imagen_popup' => "nullable|file|image|mimes:jpg,jpeg,png,webp|max:3048",
            'texto_alt_popup' => "nullable|string|max:255",
            'imagen_popup2' => "nullable|file|image|mimes:jpg,jpeg,png,webp|max:3048",
            'texto_alt_popup2' => "nullable|string|max:255",
            'imagen_popup_mobile' => "nullable|file|image|mimes:jpg,jpeg,png,webp|max:3048",
            'texto_alt_popup_mobile' => "nullable|string|max:255",
            'imagen_popup_mobile2' => "nullable|file|image|mimes:jpg,jpeg,png,webp|max:3048",
            'texto_alt_popup_mobile2' => "nullable|string|max:255",
            'popup_mobile_image' => "nullable|file|image|mimes:jpg,jpeg,png,webp|max:3048",
            'popup_mobile_image2' => "nullable|file|image|mimes:jpg,jpeg,png,webp|max:3048",
            'popup_mobile_image_count' => "nullable|integer|in:1,2",

            'imagen_email' => "nullable|file|image|mimes:jpg,jpeg,png,webp|max:3048",
            'texto_alt_email' => "nullable|string|max:255",
            'asunto' => ['nullable', 'string', 'max:255'],
            'mensaje_email' => 'nullable|string',
            'email_btn_text' => 'nullable|string|max:100',
            'email_btn_link' => 'nullable|url|max:255',
            'email_btn_bg_color' => 'nullable|string|regex:/^#([A-Fa-f0-9]{6})$/',
            'email_btn_text_color' => 'nullable|string|regex:/^#([A-Fa-f0-9]{6})$/',
            'email_time_1' => 'nullable|integer|min:-1|max:9999',
            'imagen_email_1' => 'nullable|file|image|mimes:jpg,jpeg,png,webp|max:3048',
            'asunto_1' => 'nullable|string|max:255',
            'mensaje_email_1' => 'nullable|string',
            'email_btn_text_1' => 'nullable|string|max:100',
            'email_btn_link_1' => 'nullable|url|max:255',
            'email_btn_bg_color_1' => 'nullable|string|regex:/^#([A-Fa-f0-9]{6})$/',
            'email_btn_text_color_1' => 'nullable|string|regex:/^#([A-Fa-f0-9]{6})$/',
            'delete_imagen_email_1' => 'nullable|string|in:0,1',
            'email_time_2' => 'nullable|integer|min:-1|max:9999',
            'imagen_email_2' => 'nullable|file|image|mimes:jpg,jpeg,png,webp|max:3048',
            'asunto_2' => 'nullable|string|max:255',
            'mensaje_email_2' => 'nullable|string',
            'email_btn_text_2' => 'nullable|string|max:100',
            'email_btn_link_2' => 'nullable|url|max:255',
            'email_btn_bg_color_2' => 'nullable|string|regex:/^#([A-Fa-f0-9]{6})$/',
            'email_btn_text_color_2' => 'nullable|string|regex:/^#([A-Fa-f0-9]{6})$/',
            'delete_imagen_email_2' => 'nullable|string|in:0,1',
            'email_time_3' => 'nullable|integer|min:-1|max:9999',
            'imagen_email_3' => 'nullable|file|image|mimes:jpg,jpeg,png,webp|max:3048',
            'asunto_3' => 'nullable|string|max:255',
            'mensaje_email_3' => 'nullable|string',
            'email_btn_text_3' => 'nullable|string|max:100',
            'email_btn_link_3' => 'nullable|url|max:255',
            'email_btn_bg_color_3' => 'nullable|string|regex:/^#([A-Fa-f0-9]{6})$/',
            'email_btn_text_color_3' => 'nullable|string|regex:/^#([A-Fa-f0-9]{6})$/',
            'delete_imagen_email_3' => 'nullable|string|in:0,1',

            // Imagen Whatsapp
            'imagen_whatsapp' => "nullable|file|image|mimes:jpg,jpeg,png,webp|max:3048",
            'texto_alt_whatsapp' => "nullable|string|max:2000",
            'mensaje_whatsapp' => 'nullable|string',

            // URL del video
            'video_url' => "nullable|url|max:500",

            // Productos relacionados
            'relacionados' => "sometimes|array",
            'relacionados.*' => "integer|exists:productos,id",
        ];
    }
}
