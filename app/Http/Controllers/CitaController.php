<?php

namespace App\Http\Controllers;

use App\Models\Cita;
use App\Models\Servicio;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Models\Usuario;

class CitaController extends Controller
{
    public function guardar(Request $request)
{
    $validated = $request->validate([
        'fecha' => 'required|date',
        'hora' => 'required',
        'servicio_id' => 'required|exists:servicios,id',
    ]);

    $usuarioId = Auth::id() ?? session('user_id');

    if (!$usuarioId) {
        return redirect()->route('login')->with('error', 'Debes iniciar sesión para agendar.');
    }

    $servicio = Servicio::findOrFail($validated['servicio_id']);

    $cita = Cita::create([
        'fecha' => $validated['fecha'],
        'hora' => $validated['hora'],
        'usuarioId' => $usuarioId,
        'total' => $servicio->precio ?? 0,
        'estado' => 'Pendiente',
    ]);

        return redirect()->route('citas.crear', $validated['servicio_id'])
        ->with('exito', '¡Cita agendada y horario reservado con éxito!');
}

    public function indexCliente()
    {
        $usuarioId = Auth::id() ?? session('user_id');
        $citas = Cita::with('servicio')
            ->where('usuarioid', $usuarioId)
            ->orderBy('fecha', 'desc')
            ->get();

        return view('citas.index', compact('citas'));
    }

    public function indexAdmin(Request $request)
    {
        $fechaFiltro = $request->get('fecha', date('Y-m-d'));
        $vistaAgenda = $request->get('vista', 'dia');

        $inicioBase = Carbon::parse($fechaFiltro);
        $finBase = $vistaAgenda === 'semana'
            ? $inicioBase->copy()->endOfWeek()
            : $inicioBase->copy();

        $fechaInicio = $request->get('fecha_inicio', $inicioBase->toDateString());
        $fechaFin = $request->get('fecha_fin', $finBase->toDateString());
        $servicioId = $request->get('servicio_id');

        $queryCitas = Cita::with(['usuario', 'servicios'])
            ->whereBetween('fecha', [$fechaInicio, $fechaFin]);

        if (!empty($servicioId)) {
            $queryCitas->whereHas('servicios', function ($q) use ($servicioId) {
                $q->where('servicios.id', $servicioId);
            });
        }

        $citas = $queryCitas
            ->orderBy('fecha', 'asc')
            ->orderBy('hora', 'asc')
            ->get();

        $citasHoy = Cita::whereDate('fecha', date('Y-m-d'))->count();

        $citasValidas = $citas->filter(function ($cita) {
            return is_null($cita->estado) || $cita->estado !== 'Cancelada';
        });

        $ingresosEstimados = $citasValidas->sum('total');
        $totalClientes = Usuario::where('admin', 0)->count();
        $usuarios = Usuario::orderBy('id', 'desc')->get();
        $servicios = Servicio::orderBy('nombre', 'asc')->get();

        // Datos para la gráfica  
        $ingresosPorServicio = [];
        foreach ($servicios as $srv) {
            $sumaServicio = $citasValidas->filter(function ($cita) use ($srv) {
                return $cita->relationLoaded('servicios') && $cita->servicios->contains('id', $srv->id);
            })->sum('total');

            $ingresosPorServicio[] = [
                'nombre' => $srv->nombre,
                'total' => (float) $sumaServicio,
            ];
        }

        if (collect($ingresosPorServicio)->sum('total') === 0.0 && $ingresosEstimados > 0) {
            $ingresosPorServicio = [[
                'nombre' => 'Total Citas Período',
                'total' => (float) $ingresosEstimados,
            ]];
        }

        $horariosDisponibles = session('admin_horarios', [
            '09:00', '10:00', '11:00', '14:00', '15:00', '16:00'
        ]);

        return view('citas.admin', compact(
            'citas',
            'fechaFiltro',
            'vistaAgenda',
            'fechaInicio',
            'fechaFin',
            'servicioId',
            'servicios',
            'citasHoy',
            'ingresosEstimados',
            'ingresosPorServicio',
            'totalClientes',
            'usuarios',
            'horariosDisponibles'
        ));
    }

    public function exportarCsv(Request $request)
    {
        $fechaInicio = $request->get('fecha_inicio', date('Y-m-d'));
        $fechaFin = $request->get('fecha_fin', date('Y-m-d'));
        $servicioId = $request->get('servicio_id');

        $query = Cita::with(['usuario', 'servicios'])
            ->whereBetween('fecha', [$fechaInicio, $fechaFin]);

        if (!empty($servicioId)) {
            $query->whereHas('servicios', function ($q) use ($servicioId) {
                $q->where('servicios.id', $servicioId);
            });
        }

        $citas = $query->orderBy('fecha', 'asc')->orderBy('hora', 'asc')->get();

        $fileName = "reporte_citas_{$fechaInicio}_a_{$fechaFin}.csv";

        return response()->streamDownload(function () use ($citas) {
            $handle = fopen('php://output', 'w');
            // BOM UTF-8 para que Excel abra acentos y símbolos sin dañarse
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($handle, ['ID', 'Fecha', 'Hora', 'Cliente', 'Servicios', 'Total (COP)', 'Estado'], ';');

            foreach ($citas as $cita) {
                $cliente = trim(($cita->usuario->nombre ?? 'Cliente') . ' ' . ($cita->usuario->apellido ?? ''));
                $nombresServicios = ($cita->relationLoaded('servicios') && $cita->servicios->isNotEmpty())
                    ? $cita->servicios->pluck('nombre')->join(', ')
                    : 'General';

                fputcsv($handle, [
                    $cita->id,
                    $cita->fecha,
                    $cita->hora,
                    $cliente,
                    $nombresServicios,
                    $cita->total ?? 0,
                    $cita->estado ?? 'Pendiente',
                ], ';');
            }

            fclose($handle);
        }, $fileName, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function exportarPdf(Request $request)
    {
        $fechaInicio = $request->get('fecha_inicio', date('Y-m-d'));
        $fechaFin = $request->get('fecha_fin', date('Y-m-d'));
        $servicioId = $request->get('servicio_id');

        $query = Cita::with(['usuario', 'servicios'])
            ->whereBetween('fecha', [$fechaInicio, $fechaFin]);

        if (!empty($servicioId)) {
            $query->whereHas('servicios', function ($q) use ($servicioId) {
                $q->where('servicios.id', $servicioId);
            });
        }

        $citas = $query->orderBy('fecha', 'asc')->orderBy('hora', 'asc')->get();

        $totalIngresos = $citas->filter(function ($cita) {
            return is_null($cita->estado) || $cita->estado !== 'Cancelada';
        })->sum('total');

        $servicioSeleccionado = !empty($servicioId) ? Servicio::find($servicioId) : null;

        return view('citas.reporte_pdf', compact(
            'citas',
            'fechaInicio',
            'fechaFin',
            'totalIngresos',
            'servicioSeleccionado'
        ));
    }

    public function guardarDisponibilidad(Request $request)
    {
        $request->validate([
            'horas' => 'nullable|array',
            'horas.*' => 'string',
        ]);

        session(['admin_horarios' => $request->input('horas', [])]);

        return redirect()->back()->with('exito', 'Disponibilidad horaria actualizada.');
    }

    public function actualizarEstado(Request $request, $id)
    {
        $request->validate([
            'estado' => 'required|in:Confirmada,Pendiente,Completada,Cancelada',
        ]);

        $cita = Cita::findOrFail($id);
        $cita->estado = $request->estado;

        if ($request->filled('hora')) {
            $cita->hora = $request->hora;
        }

        $cita->save();

        return redirect()->back()->with('exito', '¡La cita ha sido actualizada correctamente!');
    }

    public function edit($id)
    {
        $cita = Cita::with(['usuario', 'servicio'])->findOrFail($id);
        $servicios = Servicio::all();

        return view('citas.edit', compact('cita', 'servicios'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'servicioid' => 'required|exists:servicios,id',
            'fecha' => 'required|date',
            'hora' => 'required',
            'estado' => 'required|in:Confirmada,Pendiente,Completada,Cancelada',
        ]);

        $cita = Cita::findOrFail($id);
        $cita->update([
            'servicioid' => $request->servicioid,
            'fecha' => $request->fecha,
            'hora' => $request->hora,
            'estado' => $request->estado,
        ]);

        return redirect()->route('citas.admin')->with('exito', '¡La cita ha sido modificada y actualizada con éxito!');
    }

    public function crear($servicioId)
    {
        $servicio = Servicio::findOrFail($servicioId);

        $horariosDisponibles = session('admin_horarios', [
            '09:00', '10:00', '11:00', '14:00', '15:00', '16:00'
        ]);

        return view('citas.crear', compact('servicio', 'horariosDisponibles'));
    }

    public function destruir($id)
    {
        $cita = Cita::findOrFail($id);
        $cita->delete();

        return redirect()->back()->with('exito', '¡La cita ha sido eliminada!');
    }
}
