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

    $inicio = Carbon::parse($fechaFiltro);
    $fin = $vistaAgenda === 'semana'
        ? $inicio->copy()->endOfWeek()
        : $inicio->copy();

    $citas = Cita::with(['usuario', 'servicios'])
        ->whereBetween('fecha', [$inicio->toDateString(), $fin->toDateString()])
        ->orderBy('fecha', 'asc')
        ->orderBy('hora', 'asc')
        ->get();

    $citasHoy = Cita::whereDate('fecha', date('Y-m-d'))->count();

    $ingresosEstimados = Cita::whereBetween('fecha', [$inicio->toDateString(), $fin->toDateString()])
        ->where(function ($q) {
            $q->whereNull('estado')->orWhere('estado', '!=', 'Cancelada');
        })
        ->sum('total');

    $totalClientes = Usuario::where('admin', 0)->count();
    $usuarios = Usuario::orderBy('id', 'desc')->get();

    $horariosDisponibles = session('admin_horarios', [
        '09:00', '10:00', '11:00', '14:00', '15:00', '16:00'
    ]);

    return view('citas.admin', compact(
        'citas',
        'fechaFiltro',
        'vistaAgenda',
        'citasHoy',
        'ingresosEstimados',
        'totalClientes',
        'usuarios',
        'horariosDisponibles'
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

    public function destruir($id)
    {
        $cita = Cita::findOrFail($id);
        $cita->delete();

        return redirect()->back()->with('exito', '¡La cita ha sido eliminada!');
    }
}
