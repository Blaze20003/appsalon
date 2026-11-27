<?php

namespace App\Http\Controllers;

use App\Models\Cita;
use App\Models\Servicio;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use App\Models\Usuario;

class CitaController extends Controller
{
    public function crear($id)
    {
        $servicio = Servicio::findOrFail($id);
        return view('citas.crear', compact('servicio'));
    }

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

        Cita::create([
            'usuario_id' => $usuarioId,
            'servicio_id' => $validated['servicio_id'],
            'fecha' => $validated['fecha'],
            'hora' => $validated['hora'],
            'estado' => 'Pendiente',
        ]);

        return redirect()->route('citas.crear', $validated['servicio_id'])
            ->with('exito', '¡Cita agendada y horario reservado con éxito!');
    }

    public function indexCliente()
    {
        $usuarioId = Auth::id() ?? session('user_id');
        $citas = Cita::with('servicio')
            ->where('usuario_id', $usuarioId)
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

    $citas = Cita::with(['usuario', 'servicio'])
        ->whereBetween('fecha', [$inicio->toDateString(), $fin->toDateString()])
        ->orderBy('fecha', 'asc')
        ->orderBy('hora', 'asc')
        ->get();

    $citasHoy = Cita::whereDate('fecha', date('Y-m-d'))->count();

    $ingresosEstimados = Cita::with('servicio')
        ->whereBetween('fecha', [$inicio->toDateString(), $fin->toDateString()])
        ->where(function ($q) {
            $q->whereNull('estado')->orWhere('estado', '!=', 'Cancelada');
        })
        ->get()
        ->sum(fn($cita) => $cita->servicio->precio ?? 0);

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
            'servicio_id' => 'required|exists:servicios,id',
            'fecha' => 'required|date',
            'hora' => 'required',
            'estado' => 'required|in:Confirmada,Pendiente,Completada,Cancelada',
        ]);

        $cita = Cita::findOrFail($id);
        $cita->update([
            'servicio_id' => $request->servicio_id,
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
