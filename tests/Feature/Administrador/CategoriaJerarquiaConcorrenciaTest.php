<?php

namespace Tests\Feature\Administrador;

use App\Models\Usuario;
use App\Services\Administrador\CategoriaService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Tests\TestCase;

class CategoriaJerarquiaConcorrenciaTest extends TestCase
{
    public function test_dos_cambios_concurrentes_no_pueden_formar_un_ciclo(): void
    {
        if (! function_exists('pcntl_fork')) {
            self::markTestSkipped('La prueba requiere pcntl para ejecutar dos procesos.');
        }

        $administrador = Usuario::factory()->create([
            'nombres' => 'Administrador',
            'apellidos' => 'Concurrente',
            'rol' => 'ADMINISTRADOR',
            'estado' => 1,
        ]);
        $categoriaA = $this->crearCategoria('Concurrente A');
        $categoriaB = $this->crearCategoria('Concurrente B');

        $canales = [];
        $procesos = [];

        try {
            foreach ([
                [$categoriaA, $categoriaB],
                [$categoriaB, $categoriaA],
            ] as [$categoria, $padre]) {
                $canal = stream_socket_pair(
                    STREAM_PF_UNIX,
                    STREAM_SOCK_STREAM,
                    STREAM_IPPROTO_IP,
                );

                if ($canal === false) {
                    throw new RuntimeException('No se pudo crear el canal de sincronización.');
                }

                $pid = pcntl_fork();

                if ($pid === -1) {
                    throw new RuntimeException('No se pudo iniciar el proceso de prueba.');
                }

                if ($pid === 0) {
                    fclose($canal[0]);
                    $this->ejecutarCambioConcurrente(
                        $canal[1],
                        $administrador->id,
                        $categoria,
                        $padre,
                    );
                }

                fclose($canal[1]);
                $canales[] = $canal[0];
                $procesos[] = $pid;
            }

            foreach ($canales as $canal) {
                fwrite($canal, '1');
                fclose($canal);
            }

            $resultados = [];

            foreach ($procesos as $pid) {
                pcntl_waitpid($pid, $estado);

                $resultado = pcntl_wexitstatus($estado);
                $resultados[] = $resultado;
            }

            sort($resultados);
            $this->assertSame([0, 1], $resultados);

            $padres = DB::table('categoria_producto')
                ->whereIn('id', [$categoriaA, $categoriaB])
                ->pluck('id_categoria_padre', 'id');

            $this->assertFalse(
                ($padres[$categoriaA] ?? null) === $categoriaB
                && ($padres[$categoriaB] ?? null) === $categoriaA,
            );
        } finally {
            foreach ($canales as $canal) {
                if (is_resource($canal)) {
                    fclose($canal);
                }
            }

            DB::table('bitacora')
                ->where('id_usuario', $administrador->id)
                ->delete();
            DB::table('categoria_producto')
                ->whereIn('id', [$categoriaA, $categoriaB])
                ->update(['id_categoria_padre' => null]);
            DB::table('categoria_producto')
                ->whereIn('id', [$categoriaA, $categoriaB])
                ->delete();
            $administrador->delete();
        }
    }

    private function ejecutarCambioConcurrente(
        mixed $canal,
        int $administradorId,
        int $categoriaId,
        int $padreId,
    ): never {
        fread($canal, 1);
        DB::purge('pgsql');
        Auth::loginUsingId($administradorId);

        try {
            app(CategoriaService::class)->actualizar($categoriaId, [
                'nombre' => 'Concurrente '.$categoriaId,
                'id_categoria_padre' => $padreId,
            ]);

            fclose($canal);
            exit(0);
        } catch (ValidationException) {
            fclose($canal);
            exit(1);
        } catch (\Throwable) {
            fclose($canal);
            exit(2);
        }
    }

    private function crearCategoria(string $nombre): int
    {
        return (int) DB::table('categoria_producto')->insertGetId([
            'nombre' => $nombre,
        ]);
    }
}
