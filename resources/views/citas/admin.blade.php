@extends('layouts.app')

@section('contenido')
<div class="container py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <h2 class="fw-bold mb-0">Panel de Administración — AppSalon</h2>
            <small class="text-muted">Métricas, agenda, gestión de usuarios y disponibilidad</small>
        </div>
        <a href="{{ route('servicios.index') }}" class="btn btn-outline-dark btn-sm">Ver Catálogo Cliente</a>
    </div>

    @if(session('exito'))
        <div class="alert alert-success">{{ session('exito') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    {{-- Tarjetas de métricas --}}
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm p-3">
                <span class="text-muted small">Citas de hoy</span>
                <h3 class="fw-bold mb-0 mt-1">{{ $citasHoy }}</h3>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm p-3">
                <span class="text-muted small">Ingresos ({{ $vistaAgenda === 'semana' ? 'Semana' : 'Fecha' }})</span>
                <h3 class="fw-bold mb-0 mt-1">$ {{ number_format($ingresosEstimados, 0, ',', '.') }} COP</h3>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm p-3">
                <span class="text-muted small">Total de clientes</span>
                <h3 class="fw-bold mb-0 mt-1">{{ $totalClientes }}</h3>
            </div>
        </div>
    </div>

    {{-- Filtros de agenda por día o semana --}}
    <div class="card border-0 shadow-sm p-4 mb-4">
        <h5 class="fw-bold mb-3">Agenda de Citas</h5>
        <form method="GET" action="{{ route('citas.admin') }}" class="row g-2 mb-3">
            <div class="col-md-4">
                <input type="date" name="fecha" value="{{ $fechaFiltro }}" class="form-control">
            </div>
            <div class="col-md-4">
                <select name="vista" class="form-select">
                    <option value="dia" {{ $vistaAgenda === 'dia' ? 'selected' : '' }}>Vista por Día</option>
                    <option value="semana" {{ $vistaAgenda === 'semana' ? 'selected' : '' }}>Vista por Semana</option>
                </select>
            </div>
            <div class="col-md-4">
                <button type="submit" class="btn btn-dark w-100">Filtrar Agenda</button>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Hora</th>
                        <th>Cliente</th>
                        <th>Servicio</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($citas as $cita)
                        <tr>
                            <td>{{ $cita->fecha }}</td>
                            <td>{{ $cita->hora }}</td>
                            <td>{{ $cita->usuario->nombre ?? 'Cliente' }} {{ $cita->usuario->apellido ?? '' }}</td>
                            <td>{{ $cita->servicio->nombre ?? 'Servicio' }}</td>
                            <td>{{ $cita->estado ?? 'Pendiente' }}</td>
                            <td>
                                <a href="{{ route('citas.edit', $cita->id) }}" class="btn btn-sm btn-outline-primary">Editar</a>
                                <form action="{{ route('citas.destruir', $cita->id) }}" method="POST" class="d-inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Eliminar</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-3">No hay citas registradas en este rango.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Gestión de usuarios y disponibilidad horaria --}}
    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm p-4">
                <h5 class="fw-bold mb-3">Gestión de Usuarios</h5>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Usuario</th>
                                <th>Rol</th>
                                <th>Estado</th>
                                <th>Guardar</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($usuarios as $usr)
                                <tr>
                                    <form action="{{ route('admin.usuarios.actualizar', $usr->id) }}" method="POST">
                                        @csrf
                                        @method('PATCH')
                                        <td>{{ $usr->nombre }} <br><small class="text-muted">{{ $usr->email }}</small></td>
                                        <td>
                                            <select name="admin" class="form-select form-select-sm">
                                                <option value="0" {{ (int) $usr->admin === 0 ? 'selected' : '' }}>Cliente</option>
                                                <option value="1" {{ (int) $usr->admin === 1 ? 'selected' : '' }}>Admin</option>
                                            </select>
                                        </td>
                                        <td>
                                            <select name="confirmado" class="form-select form-select-sm">
                                                <option value="1" {{ (int) $usr->confirmado === 1 ? 'selected' : '' }}>Activo</option>
                                                <option value="0" {{ (int) $usr->confirmado === 0 ? 'selected' : '' }}>Inactivo</option>
                                            </select>
                                        </td>
                                        <td>
                                            <button type="submit" class="btn btn-sm btn-dark">OK</button>
                                        </td>
                                    </form>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card border-0 shadow-sm p-4">
                <h5 class="fw-bold mb-3">Disponibilidad Horaria</h5>
                <form action="{{ route('admin.disponibilidad.guardar') }}" method="POST">
                    @csrf
                    @php
                        $bloques = ['08:00', '09:00', '10:00', '11:00', '12:00', '14:00', '15:00', '16:00', '17:00'];
                    @endphp
                    <div class="row g-2 mb-3">
                        @foreach($bloques as $hora)
                            <div class="col-6">
                                <label class="form-check">
                                    <input type="checkbox" name="horas[]" value="{{ $hora }}" class="form-check-input"
                                        {{ in_array($hora, $horariosDisponibles) ? 'checked' : '' }}>
                                    <span class="form-check-label">{{ $hora }}</span>
                                </label>
                            </div>
                        @endforeach
                    </div>
                    <button type="submit" class="btn btn-dark w-100">Guardar Horarios</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection