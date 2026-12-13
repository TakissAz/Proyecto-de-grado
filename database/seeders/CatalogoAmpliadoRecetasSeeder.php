<?php

namespace Database\Seeders;

use App\Models\Alimento;
use App\Models\Receta;
use App\Models\RecetaAlimento;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CatalogoAmpliadoRecetasSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $alimentos = Alimento::query()->get()->keyBy('nombre');
            foreach ($this->alimentos() as $nombre => $datos) {
                $modelo = Alimento::withTrashed()->updateOrCreate(['nombre' => $nombre], $datos + ['estado' => 'activo']);
                if ($modelo->trashed()) $modelo->restore();
                $alimentos->put($nombre, $modelo);
            }

            foreach ($this->recetas() as $datos) {
                $this->guardarReceta($datos, $alimentos);
            }

            // El catálogo se completa hasta 500 recetas activas. Las propuestas
            // mantienen ingredientes disponibles en el sistema y cantidades que
            // permiten recalcular sus aportes, no son títulos de relleno.
            $faltantes = max(0, 500 - Receta::query()->where('estado', 'activo')->count());
            foreach (array_slice($this->recetasDemostracion(), 0, $faltantes) as $datos) {
                $this->guardarReceta($datos, $alimentos);
            }

            $this->mejorarPresentacionCatalogo();
        });

        $this->command?->info('Catálogo ampliado: 500 recetas nutricionales disponibles para planificación.');
    }

    private function guardarReceta(array $datos, $alimentos): void
    {
                $ingredientes = $datos['ingredientes'];
                unset($datos['ingredientes']);
                $datos['imagen_url'] = $this->imagenes()[$datos['nombre']]
                    ?? $this->imagenPorTiempo($datos['tipo_comida'], $datos['nombre']);
                $datos['preparacion'] = $this->preparacionDetallada(
                    $datos['nombre'],
                    $datos['tipo_comida'],
                    $ingredientes,
                );
                $receta = Receta::withTrashed()->updateOrCreate(['nombre' => $datos['nombre']], $datos + [
                    'porciones' => 1, 'estado' => 'activo',
                    'preparacion' => 'Lavar y medir los ingredientes. Cocinar con el método indicado, controlar la porción y servir.',
                    'observaciones' => 'Receta doméstica equilibrada para individualización por nutrición.',
                ]);
                if ($receta->trashed()) $receta->restore();
                $vigentes = [];
                foreach ($ingredientes as [$nombre, $cantidad, $unidad]) {
                    $alimento = $alimentos->get($nombre);
                    if (! $alimento) continue;
                    $factor = $cantidad / max((float) $alimento->cantidad_base, .01);
                    $aportes = [];
                    foreach (['calorias','proteinas','carbohidratos','grasas','fibra'] as $campo) {
                        $aportes["{$campo}_aporte"] = round((float) $alimento->{$campo} * $factor, 2);
                    }
                    $pivot = RecetaAlimento::withTrashed()->updateOrCreate(
                        ['id_receta'=>$receta->getKey(),'id_alimento'=>$alimento->getKey()],
                        ['cantidad'=>$cantidad,'unidad'=>$unidad] + $aportes
                    );
                    if ($pivot->trashed()) $pivot->restore();
                    $vigentes[] = $pivot->getKey();
                }
                $receta->recetaAlimentos()->whereNotIn('id_receta_alimento', $vigentes)->delete();
                $receta->recalcularTotales();
    }

    private function mejorarPresentacionCatalogo(): void
    {
        Receta::query()
            ->where('estado', 'activo')
            ->with('recetaAlimentos.alimento')
            ->orderBy('id_receta')
            ->eachById(function (Receta $receta): void {
                $ingredientes = $receta->recetaAlimentos
                    ->map(fn (RecetaAlimento $ingrediente): array => [
                        $ingrediente->alimento?->nombre ?? 'Ingrediente registrado',
                        (float) $ingrediente->cantidad,
                        $ingrediente->unidad,
                    ])
                    ->all();

                $imagen = $receta->imagen_url;
                if (! $imagen || $imagen === '/images/recetas/receta-saludable-portada.png') {
                    $imagen = $this->imagenPorTiempo($receta->tipo_comida, $receta->nombre);
                }

                $receta->forceFill([
                    'imagen_url' => $imagen,
                    'preparacion' => $this->preparacionDetallada($receta->nombre, $receta->tipo_comida, $ingredientes),
                ])->saveQuietly();
            }, 100, 'id_receta');
    }

    private function imagenPorTiempo(string $tipoComida, string $nombre): string
    {
        $imagenes = [
            'desayuno' => [
                '/images/recetas/desayuno-avena-chia-frutos-rojos.png',
                '/images/recetas/desayuno-omelette-espinaca-tomate.png',
                '/images/recetas/desayuno-tostada-palta-huevo.png',
                '/images/recetas/desayuno-yogur-avena-linaza.png',
                '/images/recetas/porridge-amaranto-pera.png',
                '/images/recetas/bowl-yogur-arandanos.png',
            ],
            'almuerzo' => [
                '/images/recetas/almuerzo-pollo-quinua-ensalada.png',
                '/images/recetas/almuerzo-pescado-camote-verduras.png',
                '/images/recetas/almuerzo-carne-verduras-arroz-integral.png',
                '/images/recetas/almuerzo-ensalada-lentejas-verduras.png',
                '/images/recetas/trucha-cebada-vainitas.png',
                '/images/recetas/bowl-poroto-quinua.png',
            ],
            'merienda' => [
                '/images/recetas/merienda-yogur-chia.png',
                '/images/recetas/merienda-manzana-nueces.png',
                '/images/recetas/merienda-frutilla-yogur.png',
                '/images/recetas/merienda-papaya-linaza.png',
                '/images/recetas/merienda-tostada-palta.png',
                '/images/recetas/merienda-batido-leche-cacao.png',
            ],
            'cena' => [
                '/images/recetas/cena-ensalada-pollo-palta.png',
                '/images/recetas/cena-sopa-verduras-huevo.png',
                '/images/recetas/cena-pescado-verduras-vapor.png',
                '/images/recetas/cena-crema-zapallo-pollo.png',
                '/images/recetas/cena-omelette-verduras.png',
                '/images/recetas/cena-sopa-lentejas.png',
            ],
        ];

        $opciones = $imagenes[$tipoComida] ?? ['/images/recetas/receta-saludable-portada.png'];

        return $opciones[abs(crc32($nombre)) % count($opciones)];
    }

    /** @param array<int, array{0:string, 1:float|int, 2:string}> $ingredientes */
    private function preparacionDetallada(string $nombre, string $tipoComida, array $ingredientes): string
    {
        $medidas = collect($ingredientes)
            ->map(function (array $ingrediente): string {
                [$alimento, $cantidad, $unidad] = $ingrediente;
                $cantidadVisible = fmod((float) $cantidad, 1.0) === 0.0
                    ? (string) (int) $cantidad
                    : rtrim(rtrim(number_format((float) $cantidad, 2, ',', ''), '0'), ',');

                return "{$cantidadVisible} {$unidad} de {$alimento}";
            })
            ->implode(', ');
        $nombreMin = mb_strtolower($nombre);
        $pasos = [
            '1. Lávate las manos, lava las frutas y verduras, y utiliza utensilios limpios.',
            "2. Mide una porción individual: {$medidas}.",
        ];

        if (str_contains($nombreMin, 'sopa') || str_contains($nombreMin, 'crema') || str_contains($nombreMin, 'guiso')) {
            $pasos[] = '3. Cocina las verduras con agua hasta que estén suaves. Incorpora los ingredientes que requieran cocción y deja hervir a fuego bajo hasta integrar los sabores.';
        } elseif (str_contains($nombreMin, 'ensalada') || str_contains($nombreMin, 'bowl')) {
            $pasos[] = '3. Cocina previamente la proteína, cereal o legumbre cuando corresponda. Mezcla con las verduras y la fruta ya cortadas, sin exceder la porción indicada.';
        } elseif (str_contains($nombreMin, 'tostada') || str_contains($nombreMin, 'tortilla') || str_contains($nombreMin, 'omelette')) {
            $pasos[] = '3. Cocina la preparación en sartén antiadherente o tuesta el pan. Si lleva huevo o proteína cruda, verifica que esté completamente cocida.';
        } elseif (str_contains($nombreMin, 'avena') || str_contains($nombreMin, 'porridge')) {
            $pasos[] = '3. Cocina la avena con el líquido indicado a fuego bajo, removiendo hasta obtener una textura suave. Agrega la fruta y semillas al momento de servir.';
        } elseif (str_contains($nombreMin, 'batido') || str_contains($nombreMin, 'smoothie')) {
            $pasos[] = '3. Licúa los ingredientes líquidos y sólidos hasta obtener una mezcla uniforme. No añadas azúcar ni jarabes.';
        } else {
            $pasos[] = '3. Cocina, calienta o combina los ingredientes según corresponda, usando el método más sencillo y sin añadir azúcar ni frituras.';
        }

        $pasos[] = '4. Sirve inmediatamente en un plato o recipiente individual y respeta la cantidad planificada.';
        $pasos[] = "5. Consume esta preparación como {$tipoComida}; si necesitas un ajuste, regístralo para que nutrición pueda revisarlo.";

        return implode("\n", $pasos);
    }

    private function alimentos(): array
    {
        $a = fn (string $grupo, float $kcal, float $p, float $c, float $g, float $f, ?int $ig = null): array => [
            'grupo_alimentario'=>$grupo, 'unidad_base'=>'g', 'cantidad_base'=>100,
            'calorias'=>$kcal, 'proteinas'=>$p, 'carbohidratos'=>$c, 'grasas'=>$g, 'fibra'=>$f,
            'indice_glucemico'=>$ig, 'disponibilidad_temporal'=>'todo_el_anio',
        ];
        return [
            'Clara de huevo'=>$a('proteinas',52,10.9,.7,.2,0,0), 'Pavo'=>$a('proteinas',135,29,0,1.8,0,0),
            'Salmón'=>$a('proteinas',208,20,0,13,0,0), 'Trucha'=>$a('proteinas',148,20.5,0,6.5,0,0),
            'Tofu'=>$a('proteinas',144,17.3,2.8,8.7,2.3,15), 'Poroto negro'=>$a('legumbres',132,8.9,23.7,.5,8.7,30),
            'Arveja'=>$a('legumbres',81,5.4,14.5,.4,5.1,35), 'Amaranto'=>$a('cereales_integrales',371,13.6,65.3,7,6.7,35),
            'Cebada'=>$a('cereales_integrales',123,2.3,28.2,.4,3.8,28), 'Fideo integral'=>$a('cereales_integrales',149,5.5,30.1,1.4,3.9,42),
            'Tortilla integral'=>$a('cereales_integrales',312,9.5,52,7.5,8,45), 'Granola sin azúcar'=>$a('cereales_integrales',410,10,60,14,9,48),
            'Arándano'=>$a('frutas',57,.7,14.5,.3,2.4,25), 'Pera'=>$a('frutas',57,.4,15.2,.1,3.1,38),
            'Durazno'=>$a('frutas',39,.9,9.5,.3,1.5,28), 'Naranja'=>$a('frutas',47,.9,11.8,.1,2.4,43),
            'Mandarina'=>$a('frutas',53,.8,13.3,.3,1.8,42), 'Kiwi'=>$a('frutas',61,1.1,14.7,.5,3,50),
            'Piña'=>$a('frutas',50,.5,13.1,.1,1.4,59), 'Plátano'=>$a('frutas',89,1.1,22.8,.3,2.6,51),
            'Calabacín'=>$a('verduras',17,1.2,3.1,.3,1,15), 'Coliflor'=>$a('verduras',25,1.9,5,.3,2,15),
            'Repollo morado'=>$a('verduras',31,1.4,7.4,.2,2.1,15), 'Champiñón'=>$a('verduras',22,3.1,3.3,.3,1,15),
            'Apio'=>$a('verduras',16,.7,3,.2,1.6,15), 'Remolacha'=>$a('verduras',43,1.6,9.6,.2,2.8,61),
            'Vainita'=>$a('verduras',31,1.8,7,.2,2.7,15), 'Rúcula'=>$a('verduras',25,2.6,3.7,.7,1.6,15),
            'Semilla de calabaza'=>$a('semillas',559,30.2,10.7,49,6,15), 'Sésamo'=>$a('semillas',573,17.7,23.4,49.7,11.8,35),
            'Mantequilla de maní sin azúcar'=>$a('grasas_saludables',588,25,20,50,6,14),
            'Bebida de almendra sin azúcar'=>$a('bebidas',15,.6,.6,1.2,.3,25),
            'Yogur sin lactosa natural'=>$a('lacteos',63,5.3,7,1.6,0,35),
        ];
    }

    private function imagenes(): array
    {
        return [
            'Porridge de amaranto con pera y canela' => '/images/recetas/porridge-amaranto-pera.png',
            'Tortilla integral de pavo y palta' => '/images/recetas/tortilla-pavo-palta.png',
            'Bowl de yogur sin lactosa con arándanos' => '/images/recetas/bowl-yogur-arandanos.png',
            'Omelette de claras con champiñón' => '/images/recetas/omelette-champinon.png',
            'Avena nocturna con bebida de almendra y kiwi' => '/images/recetas/avena-nocturna-kiwi.png',
            'Tostada integral con pavo y rúcula' => '/images/recetas/tostada-pavo-rucula.png',
            'Granola sin azúcar con yogur y durazno' => '/images/recetas/granola-yogur-durazno.png',
            'Revuelto de tofu con verduras' => '/images/recetas/revuelto-tofu-verduras.png',
            'Trucha al horno con cebada y vainitas' => '/images/recetas/trucha-cebada-vainitas.png',
            'Pavo salteado con fideo integral y verduras' => '/images/recetas/pavo-fideo-verduras.png',
            'Bowl de poroto negro, quinua y palta' => '/images/recetas/bowl-poroto-quinua.png',
            'Salmón con camote y ensalada de rúcula' => '/images/recetas/salmon-camote-rucula.png',
            'Tofu dorado con arroz integral y brócoli' => '/images/recetas/tofu-arroz-brocoli.png',
            'Ensalada de lentejas con remolacha y huevo' => '/images/recetas/ensalada-lentejas-remolacha.png',
            'Pollo al horno con coliflor y papa' => '/images/recetas/pollo-coliflor-papa.png',
            'Carne magra con puré de zapallo y ensalada' => '/images/recetas/carne-zapallo-ensalada.png',
            'Pera con mantequilla de maní' => '/images/recetas/pera-mantequilla-mani.png',
            'Yogur sin lactosa con semillas de calabaza' => '/images/recetas/yogur-semillas-calabaza.png',
            'Mandarina con almendras' => '/images/recetas/mandarina-almendras.png',
            'Batido de bebida de almendra, cacao y plátano' => '/images/recetas/batido-almendra-cacao-platano.png',
            'Tostada integral con pavo' => '/images/recetas/merienda-tostada-integral-pavo.png',
            'Kiwi con yogur sin lactosa y chía' => '/images/recetas/merienda-kiwi-yogur-chia.png',
            'Durazno con nueces' => '/images/recetas/merienda-durazno-nueces.png',
            'Crema de coliflor con pollo desmenuzado' => '/images/recetas/cena-crema-coliflor-pollo.png',
            'Ensalada de salmón, palta y rúcula' => '/images/recetas/cena-ensalada-salmon-palta-rucula.png',
            'Sopa de cebada con verduras y pavo' => '/images/recetas/cena-sopa-cebada-pavo.png',
            'Tortilla de calabacín y champiñones' => '/images/recetas/cena-tortilla-calabacin-champinones.png',
            'Ensalada tibia de tofu y vainitas' => '/images/recetas/cena-ensalada-tofu-vainitas.png',
            'Pescado al vapor con puré de coliflor' => '/images/recetas/cena-pescado-pure-coliflor.png',
            'Crema de calabacín con huevo pochado' => '/images/recetas/cena-crema-calabacin-huevo.png',
        ];
    }

    private function recetas(): array
    {
        $r = fn (string $n, string $t, array $i, int $m=20): array => ['nombre'=>$n,'descripcion'=>$n.' en porción individual.','tipo_comida'=>$t,'tiempo_preparacion_minutos'=>$m,'ingredientes'=>$i];
        $i = fn (string $n, float $c, string $u='g'): array => [$n,$c,$u];
        return [
            $r('Porridge de amaranto con pera y canela','desayuno',[$i('Amaranto',45),$i('Pera',120),$i('Canela',2)]),
            $r('Tortilla integral de pavo y palta','desayuno',[$i('Tortilla integral',55),$i('Pavo',70),$i('Palta',40),$i('Tomate',50)]),
            $r('Bowl de yogur sin lactosa con arándanos','desayuno',[$i('Yogur sin lactosa natural',180),$i('Arándano',100),$i('Chía',10)]),
            $r('Omelette de claras con champiñón','desayuno',[$i('Clara de huevo',150),$i('Champiñón',70),$i('Espinaca',50),$i('Aceite de oliva',5,'ml')]),
            $r('Avena nocturna con bebida de almendra y kiwi','desayuno',[$i('Avena',45),$i('Bebida de almendra sin azúcar',180,'ml'),$i('Kiwi',100),$i('Linaza',8)]),
            $r('Tostada integral con pavo y rúcula','desayuno',[$i('Pan integral',60),$i('Pavo',65),$i('Rúcula',30),$i('Tomate',50)]),
            $r('Granola sin azúcar con yogur y durazno','desayuno',[$i('Granola sin azúcar',35),$i('Yogur sin lactosa natural',170),$i('Durazno',120)]),
            $r('Revuelto de tofu con verduras','desayuno',[$i('Tofu',130),$i('Pimentón',40),$i('Espinaca',50),$i('Cebolla',25)]),

            $r('Trucha al horno con cebada y vainitas','almuerzo',[$i('Trucha',150),$i('Cebada',160),$i('Vainita',100),$i('Aceite de oliva',5,'ml')],35),
            $r('Pavo salteado con fideo integral y verduras','almuerzo',[$i('Pavo',140),$i('Fideo integral',160),$i('Calabacín',80),$i('Pimentón',50)],30),
            $r('Bowl de poroto negro, quinua y palta','almuerzo',[$i('Poroto negro',160),$i('Quinua',130),$i('Palta',45),$i('Tomate',60)]),
            $r('Salmón con camote y ensalada de rúcula','almuerzo',[$i('Salmón',140),$i('Camote',170),$i('Rúcula',50),$i('Pepino',60)],35),
            $r('Tofu dorado con arroz integral y brócoli','almuerzo',[$i('Tofu',160),$i('Arroz integral',150),$i('Brócoli',110),$i('Sésamo',8)]),
            $r('Ensalada de lentejas con remolacha y huevo','almuerzo',[$i('Lentejas',170),$i('Remolacha',90),$i('Huevo',1,'unidad'),$i('Rúcula',40)]),
            $r('Pollo al horno con coliflor y papa','almuerzo',[$i('Pollo',145),$i('Coliflor',120),$i('Papa',150),$i('Aceite de oliva',5,'ml')],40),
            $r('Carne magra con puré de zapallo y ensalada','almuerzo',[$i('Carne magra',135),$i('Zapallo',200),$i('Repollo morado',70),$i('Tomate',50)],35),

            $r('Pera con mantequilla de maní','merienda',[$i('Pera',150),$i('Mantequilla de maní sin azúcar',15)]),
            $r('Yogur sin lactosa con semillas de calabaza','merienda',[$i('Yogur sin lactosa natural',170),$i('Semilla de calabaza',15)]),
            $r('Mandarina con almendras','merienda',[$i('Mandarina',160),$i('Almendras',18)]),
            $r('Batido de bebida de almendra, cacao y plátano','merienda',[$i('Bebida de almendra sin azúcar',220,'ml'),$i('Cacao amargo',8),$i('Plátano',70)]),
            $r('Tostada integral con pavo','merienda',[$i('Pan integral',40),$i('Pavo',50),$i('Tomate',40)]),
            $r('Kiwi con yogur sin lactosa y chía','merienda',[$i('Kiwi',110),$i('Yogur sin lactosa natural',130),$i('Chía',8)]),
            $r('Durazno con nueces','merienda',[$i('Durazno',150),$i('Nueces',18)]),

            $r('Crema de coliflor con pollo desmenuzado','cena',[$i('Coliflor',220),$i('Pollo',100),$i('Cebolla',30),$i('Aceite de oliva',3,'ml')],30),
            $r('Ensalada de salmón, palta y rúcula','cena',[$i('Salmón',110),$i('Palta',45),$i('Rúcula',60),$i('Pepino',60)]),
            $r('Sopa de cebada con verduras y pavo','cena',[$i('Cebada',120),$i('Pavo',100),$i('Zanahoria',60),$i('Apio',40)],35),
            $r('Tortilla de calabacín y champiñones','cena',[$i('Huevo',2,'unidad'),$i('Calabacín',90),$i('Champiñón',70),$i('Cebolla',20)]),
            $r('Ensalada tibia de tofu y vainitas','cena',[$i('Tofu',130),$i('Vainita',100),$i('Tomate',60),$i('Sésamo',8)]),
            $r('Pescado al vapor con puré de coliflor','cena',[$i('Pescado',130),$i('Coliflor',190),$i('Acelga',60)]),
            $r('Crema de calabacín con huevo pochado','cena',[$i('Calabacín',220),$i('Huevo',1,'unidad'),$i('Cebolla',30),$i('Aceite de oliva',3,'ml')]),
        ];
    }

    /**
     * Banco de preparaciones para demostración. Se construye a partir de
     * alimentos ya registrados y conserva tiempos de comida, porciones y
     * preparaciones entendibles para la planificación nutricional.
     *
     * @return array<int, array<string, mixed>>
     */
    private function recetasDemostracion(): array
    {
        $recetas = [];
        $agregar = function (string $nombre, string $tipo, array $ingredientes, int $minutos, string $descripcion, string $preparacion) use (&$recetas): void {
            $recetas[$nombre] = [
                'nombre' => $nombre,
                'tipo_comida' => $tipo,
                'descripcion' => $descripcion,
                'tiempo_preparacion_minutos' => $minutos,
                'porciones' => 1,
                'preparacion' => $preparacion,
                'observaciones' => 'Preparación de demostración. Ajustar porciones y restricciones con criterio profesional.',
                'ingredientes' => $ingredientes,
            ];
        };
        $g = fn (string $nombre, float $cantidad): array => [$nombre, $cantidad, 'g'];
        $ml = fn (string $nombre, float $cantidad): array => [$nombre, $cantidad, 'ml'];
        $unidad = fn (string $nombre, float $cantidad): array => [$nombre, $cantidad, 'unidad'];

        $frutas = [
            'Frutilla' => 130, 'Papaya' => 160, 'Manzana' => 140, 'Pera' => 140,
            'Durazno' => 150, 'Mandarina' => 160, 'Kiwi' => 110, 'Piña' => 150,
            'Plátano' => 75, 'Arándano' => 100,
        ];
        $semillas = ['Chía' => 10, 'Linaza' => 10, 'Sésamo' => 8, 'Semilla de calabaza' => 12];

        foreach ($frutas as $fruta => $cantidadFruta) {
            foreach ($semillas as $semilla => $cantidadSemilla) {
                $agregar(
                    "Avena tibia con {$fruta} y {$semilla}",
                    'desayuno',
                    [$g('Avena', 42), $ml('Leche descremada', 180), $g($fruta, $cantidadFruta), $g($semilla, $cantidadSemilla), $g('Canela', 2)],
                    15,
                    "Avena cocida con {$fruta} fresca y {$semilla}.",
                    'Cocinar la avena con leche descremada y canela. Servir con la fruta lavada y la semilla por encima.'
                );
                $agregar(
                    "Bowl de yogur con {$fruta} y {$semilla}",
                    'desayuno',
                    [$g('Yogur natural sin azúcar', 180), $g($fruta, $cantidadFruta), $g($semilla, $cantidadSemilla), $g('Avena', 25)],
                    8,
                    "Bowl de yogur natural, {$fruta} y {$semilla}.",
                    'Mezclar el yogur con la avena. Agregar la fruta en trozos y terminar con la semilla.'
                );
            }
        }

        $desayunosSalados = [
            ['Huevo', 2, 'unidad'], ['Clara de huevo', 150, 'g'], ['Pavo', 70, 'g'],
            ['Queso fresco bajo en grasa', 55, 'g'], ['Tofu', 120, 'g'],
        ];
        $verduras = ['Espinaca' => 60, 'Tomate' => 70, 'Champiñón' => 75, 'Calabacín' => 85, 'Pimentón' => 55, 'Acelga' => 65];
        foreach ($desayunosSalados as [$proteina, $cantidadProteina, $unidadProteina]) {
            foreach ($verduras as $verdura => $cantidadVerdura) {
                $ingredienteProteina = $unidadProteina === 'unidad' ? $unidad($proteina, $cantidadProteina) : $g($proteina, $cantidadProteina);
                $agregar(
                    "Tostada integral de {$proteina} con {$verdura}",
                    'desayuno',
                    [$g('Pan integral', 60), $ingredienteProteina, $g($verdura, $cantidadVerdura), $g('Tomate', 35), $ml('Aceite de oliva', 3)],
                    12,
                    "Tostada integral con {$proteina} y {$verdura}.",
                    'Tostar el pan. Cocinar o calentar la proteína con la verdura y servir sobre el pan.'
                );
            }
        }

        $proteinas = ['Pollo' => 135, 'Pavo' => 135, 'Pescado' => 145, 'Trucha' => 145, 'Atún' => 115, 'Carne magra' => 130, 'Tofu' => 155];
        $acompanamientos = ['Quinua' => 145, 'Arroz integral' => 155, 'Cebada' => 150, 'Fideo integral' => 150, 'Papa' => 170, 'Camote' => 175];
        $vegetalesPlato = ['Brócoli' => 100, 'Vainita' => 105, 'Coliflor' => 130, 'Calabacín' => 110, 'Acelga' => 90, 'Repollo morado' => 85];
        foreach ($proteinas as $proteina => $cantidadProteina) {
            foreach ($acompanamientos as $acompanamiento => $cantidadAcompanamiento) {
                $vegetal = array_key_first($vegetalesPlato);
                $cantidadVegetal = $vegetalesPlato[$vegetal];
                $agregar(
                    "{$proteina} a la plancha con {$acompanamiento} y {$vegetal}",
                    'almuerzo',
                    [$g($proteina, $cantidadProteina), $g($acompanamiento, $cantidadAcompanamiento), $g($vegetal, $cantidadVegetal), $g('Tomate', 60), $ml('Aceite de oliva', 5)],
                    30,
                    "Plato principal de {$proteina}, {$acompanamiento} y verduras.",
                    'Cocinar la proteína a la plancha. Calentar el acompañamiento y servir con las verduras y aceite de oliva medido.'
                );
                $vegetalesPlato = array_merge(array_slice($vegetalesPlato, 1, null, true), [$vegetal => $cantidadVegetal]);
            }
        }

        $legumbres = ['Lentejas' => 175, 'Garbanzos' => 170, 'Poroto negro' => 165, 'Arveja' => 170];
        foreach ($legumbres as $legumbre => $cantidadLegumbre) {
            foreach (['Quinua' => 120, 'Arroz integral' => 130, 'Cebada' => 130, 'Papa' => 145, 'Camote' => 145] as $acompanamiento => $cantidadAcompanamiento) {
                $agregar(
                    "Bowl de {$legumbre} con {$acompanamiento} y verduras",
                    'almuerzo',
                    [$g($legumbre, $cantidadLegumbre), $g($acompanamiento, $cantidadAcompanamiento), $g('Espinaca', 60), $g('Tomate', 65), $g('Pepino', 55), $ml('Aceite de oliva', 5)],
                    25,
                    "Bowl de legumbres con {$acompanamiento} y verduras frescas.",
                    'Combinar la legumbre y el acompañamiento cocidos. Añadir las verduras lavadas y condimentar con el aceite medido.'
                );
            }
        }

        foreach ($frutas as $fruta => $cantidadFruta) {
            foreach (['Almendras' => 18, 'Nueces' => 16, 'Mantequilla de maní sin azúcar' => 15, 'Yogur natural sin azúcar' => 130, 'Yogur sin lactosa natural' => 130, 'Queso fresco bajo en grasa' => 40] as $acompanante => $cantidadAcompanante) {
                $agregar(
                    "{$fruta} con {$acompanante}",
                    'merienda',
                    [$g($fruta, $cantidadFruta), $g($acompanante, $cantidadAcompanante)],
                    5,
                    "Merienda de {$fruta} con {$acompanante} en porción individual.",
                    'Lavar y cortar la fruta si corresponde. Servir con el acompañante medido.'
                );
            }
        }
        foreach ($semillas as $semilla => $cantidadSemilla) {
            foreach (['Yogur natural sin azúcar' => 170, 'Yogur sin lactosa natural' => 170, 'Bebida de almendra sin azúcar' => 220] as $base => $cantidadBase) {
                $ingredienteBase = $base === 'Bebida de almendra sin azúcar' ? $ml($base, $cantidadBase) : $g($base, $cantidadBase);
                $agregar(
                    "{$base} con {$semilla} y canela",
                    'merienda',
                    [$ingredienteBase, $g($semilla, $cantidadSemilla), $g('Canela', 1), $g('Avena', 18)],
                    6,
                    "Merienda simple con {$base}, {$semilla} y avena.",
                    'Mezclar los ingredientes y servir frío. En bebida, licuar hasta integrar.'
                );
            }
        }

        foreach ($proteinas as $proteina => $cantidadProteina) {
            foreach (['Brócoli' => 120, 'Coliflor' => 150, 'Calabacín' => 150, 'Acelga' => 100, 'Vainita' => 115, 'Zapallo' => 200] as $verdura => $cantidadVerdura) {
                $agregar(
                    "Cena de {$proteina} con {$verdura} y ensalada fresca",
                    'cena',
                    [$g($proteina, min($cantidadProteina, 130)), $g($verdura, $cantidadVerdura), $g('Lechuga', 55), $g('Tomate', 60), $g('Pepino', 50), $ml('Aceite de oliva', 4)],
                    25,
                    "Cena ligera de {$proteina} con {$verdura} y ensalada.",
                    'Cocinar la proteína y la verdura al horno, vapor o plancha. Servir con la ensalada fresca y el aceite medido.'
                );
            }
        }
        foreach ($legumbres as $legumbre => $cantidadLegumbre) {
            foreach (['Zapallo' => 180, 'Acelga' => 80, 'Coliflor' => 140, 'Calabacín' => 150, 'Zanahoria' => 85] as $verdura => $cantidadVerdura) {
                $agregar(
                    "Sopa ligera de {$legumbre} y {$verdura}",
                    'cena',
                    [$g($legumbre, min($cantidadLegumbre, 150)), $g($verdura, $cantidadVerdura), $g('Cebolla', 35), $g('Tomate', 50), $ml('Aceite de oliva', 3)],
                    35,
                    "Sopa casera de {$legumbre} con {$verdura}.",
                    'Cocinar los vegetales con agua hasta ablandar. Incorporar la legumbre cocida y servir caliente.'
                );
            }
        }

        foreach ($proteinas as $proteina => $cantidadProteina) {
            foreach (['Brócoli' => 100, 'Vainita' => 100, 'Coliflor' => 120, 'Calabacín' => 120, 'Repollo morado' => 75, 'Rúcula' => 55] as $verdura => $cantidadVerdura) {
                $agregar(
                    "Ensalada templada de {$proteina} con {$verdura}",
                    'almuerzo',
                    [$g($proteina, min($cantidadProteina, 125)), $g($verdura, $cantidadVerdura), $g('Quinua', 115), $g('Tomate', 60), $g('Pepino', 50), $ml('Aceite de oliva', 5)],
                    22,
                    "Ensalada templada de {$proteina}, quinua y {$verdura}.",
                    'Cocinar la proteína y la quinua. Mezclar tibias con las verduras lavadas y aliñar con aceite de oliva medido.'
                );
            }
        }

        foreach ($legumbres as $legumbre => $cantidadLegumbre) {
            foreach (['Quinua' => 115, 'Arroz integral' => 125, 'Cebada' => 125, 'Papa' => 135, 'Camote' => 135] as $acompanamiento => $cantidadAcompanamiento) {
                $agregar(
                    "Guiso casero de {$legumbre} con {$acompanamiento}",
                    'almuerzo',
                    [$g($legumbre, min($cantidadLegumbre, 160)), $g($acompanamiento, $cantidadAcompanamiento), $g('Zanahoria', 65), $g('Tomate', 70), $g('Cebolla', 35), $g('Espinaca', 45), $ml('Aceite de oliva', 4)],
                    35,
                    "Guiso de {$legumbre} con {$acompanamiento} y verduras.",
                    'Sofreír suavemente las verduras con el aceite medido. Añadir la legumbre y el acompañamiento cocidos, integrar y servir.'
                );
            }
        }

        foreach ($proteinas as $proteina => $cantidadProteina) {
            foreach (['Brócoli' => 100, 'Vainita' => 105, 'Coliflor' => 125, 'Calabacín' => 125, 'Acelga' => 80, 'Pimentón' => 65] as $verdura => $cantidadVerdura) {
                $agregar(
                    "Salteado de {$proteina} con {$verdura} y arroz integral",
                    'cena',
                    [$g($proteina, min($cantidadProteina, 120)), $g('Arroz integral', 105), $g($verdura, $cantidadVerdura), $g('Cebolla', 30), $ml('Aceite de oliva', 4)],
                    25,
                    "Salteado nocturno de {$proteina}, {$verdura} y arroz integral.",
                    'Cocinar la proteína y las verduras a fuego medio con el aceite medido. Incorporar el arroz integral cocido y servir.'
                );
            }
        }

        foreach (['Pollo' => 100, 'Pavo' => 100, 'Pescado' => 110, 'Tofu' => 120] as $proteina => $cantidadProteina) {
            foreach (['Zapallo' => 220, 'Coliflor' => 210, 'Calabacín' => 220, 'Brócoli' => 180, 'Acelga' => 140] as $verdura => $cantidadVerdura) {
                $agregar(
                    "Crema de {$verdura} con {$proteina}",
                    'cena',
                    [$g($verdura, $cantidadVerdura), $g($proteina, $cantidadProteina), $g('Cebolla', 30), $ml('Leche descremada', 80), $ml('Aceite de oliva', 3)],
                    30,
                    "Crema de {$verdura} con {$proteina} en porción individual.",
                    'Cocinar la verdura y cebolla hasta ablandar, licuar con leche descremada y servir con la proteína cocida.'
                );
            }
        }

        return array_values($recetas);
    }
}
