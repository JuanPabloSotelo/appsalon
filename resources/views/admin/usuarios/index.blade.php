@extends('layouts.app')

@section('title', 'Gestión de usuarios')

@section('content')
<div class="container py-4">
    <h1 class="h3 fw-bold mb-4"><i class="bi bi-people text-salon"></i> Gestión de usuarios</h1>

    @if (session('mensaje'))
        <div class="alert alert-success">{{ session('mensaje') }}</div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    <form method="GET" class="row g-2 mb-3">
        <div class="col-auto">
            <input type="text" name="busqueda" value="{{ $busqueda }}" class="form-control" placeholder="Buscar por nombre o email">
        </div>
        <div class="col-auto">
            <button class="btn btn-outline-secondary" type="submit"><i class="bi bi-search"></i> Buscar</button>
        </div>
    </form>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Nombre</th>
                        <th>Email</th>
                        <th class="text-center">Rol</th>
                        <th class="text-center">Estado</th>
                        <th class="text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($usuarios as $usuario)
                        <tr>
                            <td>{{ $usuario->nombreCompleto() }}</td>
                            <td>{{ $usuario->email }}</td>
                            <td class="text-center">
                                <span class="badge bg-{{ $usuario->admin ? 'dark' : 'secondary' }}">
                                    {{ $usuario->admin ? 'Administrador' : 'Cliente' }}
                                </span>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-{{ $usuario->activo ? 'success' : 'danger' }}">
                                    {{ $usuario->activo ? 'Activo' : 'Inactivo' }}
                                </span>
                            </td>
                            <td class="text-center">
                                @if ($usuario->id !== auth()->id())
                                    <form method="POST" action="{{ route('admin.usuarios.toggleActivo', $usuario) }}" class="d-inline">
                                        @csrf @method('PATCH')
                                        <button class="btn btn-sm btn-outline-{{ $usuario->activo ? 'danger' : 'success' }}" type="submit">
                                            {{ $usuario->activo ? 'Desactivar' : 'Activar' }}
                                        </button>
                                    </form>

                                    <form method="POST" action="{{ route('admin.usuarios.actualizarRol', $usuario) }}" class="d-inline">
                                        @csrf @method('PATCH')
                                        <input type="hidden" name="admin" value="{{ $usuario->admin ? 0 : 1 }}">
                                        <button class="btn btn-sm btn-outline-dark" type="submit">
                                            Hacer {{ $usuario->admin ? 'cliente' : 'admin' }}
                                        </button>
                                    </form>
                                @else
                                    <span class="text-muted small">(tú)</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">
        {{ $usuarios->links() }}
    </div>
</div>
@endsection