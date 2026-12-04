@extends('layouts.app')

@section('content')
<div class="container-fluid mt-4">
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show p-2 small mb-3" role="alert">
            <strong>¡Éxito!</strong> {{ session('success') }}
            <button type="button" class="btn-close py-2" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="card shadow">
        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
            <h4 class="mb-0">Listado de Reglas de Precio y Promociones</h4>
            <a href="{{ route('reglas.create') }}" class="btn btn-light btn-sm fw-bold">
                + Crear Regla
            </a>
        </div>
        <div class="card-body">
            <!-- Buscador rápido en la tabla -->
            <div class="mb-3">
                <input type="text" id="buscador-tabla-reglas" class="form-control" placeholder="Buscar por nombre de regla, tipo o producto...">
            </div>

            <div class="table-responsive">
                <table class="table table-hover table-bordered align-middle" id="tabla-reglas">
                    <thead class="table-light">
                        <tr>
                            <th>Nombre</th>
                            <th>Tipo de Regla</th>
                            <th>Condición / Activador</th>
                            <th>Beneficio / Efecto</th>
                            <th>Vigencia</th>
                            <th>Modo Caja / Móvil</th>
                            <th>Prioridad</th>
                            <th>Productos Vinculados</th>
                            <th class="text-center">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($reglas as $regla)
                            <tr class="fila-regla-row">
                                <td class="fw-bold text-dark text-search">{{ $regla->nombre }}</td>
                                <td class="text-search">
                                    @if($regla->tipo_regla === 'escala_cantidad')
                                        <span class="badge bg-info text-dark">Escala (Mayoreo)</span>
                                    @elseif($regla->tipo_regla === 'bonificacion')
                                        <span class="badge bg-warning text-dark">Bonificación</span>
                                    @elseif($regla->tipo_regla === 'descuento_fijo')
                                        <span class="badge bg-danger">Descuento Fijo</span>
                                    @elseif($regla->tipo_regla === 'combo_mixto')
                                        <span class="badge" style="background-color: #6f42c1; color: white;">Combo Mixto</span>
                                    @endif
                                </td>
                                <td>
                                    Mínimo: <strong>{{ $regla->cantidad_minima }} und.</strong>
                                    @if($regla->cantidad_paso)
                                        <br><small class="text-muted">Por cada: {{ $regla->cantidad_paso }} und.</small>
                                    @endif
                                </td>
                                <td class="text-search">
                                    @if($regla->tipo_beneficio === 'precio_fijo')
                                        Precio Cerrado: <strong>Q.{{ number_format($regla->valor_beneficio, 2) }}</strong>
                                    @elseif($regla->tipo_beneficio === 'porcentaje')
                                        Descuento: <strong>{{ number_format($regla->valor_beneficio, 2) }}%</strong>
                                    @elseif($regla->tipo_beneficio === 'unidad_gratis')
                                        Regalo: <strong>{{ (int)$regla->valor_beneficio }} und. Gratis</strong>
                                        @if($regla->productoBonificado)
                                            <br><span class="badge bg-success mt-1">Producto: {{ $regla->productoBonificado->nombre }}</span>
                                        @else
                                            <br><small class="text-muted">(Mismo producto comprado)</small>
                                        @endif
                                    @elseif($regla->tipo_beneficio === 'eleccion_libre')
                                        Regalo: <strong>{{ (int)$regla->valor_beneficio }} und. a Libre Elección</strong>
                                        <br><span class="badge bg-primary mt-1">Vendedor escoge el regalo</span>
                                    @endif
                                </td>
                                <td class="small">
                                    @if($regla->fecha_inicio || $regla->fecha_fin)
                                        <span>Inicia: {{ $regla->fecha_inicio ? \Carbon\Carbon::parse($regla->fecha_inicio)->format('d/m/Y H:i') : 'Inmediato' }}</span><br>
                                        <span>Termina: {{ $regla->fecha_fin ? \Carbon\Carbon::parse($regla->fecha_fin)->format('d/m/Y H:i') : 'Indefinido' }}</span>
                                    @else
                                        <span class="text-success fw-bold">Siempre Activa</span>
                                    @endif
                                </td>
                                <td>
                                    @if($regla->requiere_confirmacion)
                                        <span class="badge bg-light text-warning border border-warning">Preguntar antes</span>
                                    @else
                                        <span class="badge bg-light text-success border border-success">Directo (Auto)</span>
                                    @endif
                                </td>
                                <td>
                                    @if($regla->prioritaria)
                                        <span class="badge bg-dark">Alta</span>
                                    @else
                                        <span class="badge bg-secondary text-white">Normal</span>
                                    @endif
                                </td>
                                <td class="text-search">
                                    <button class="btn btn-outline-secondary btn-sm py-0 px-2" type="button" data-bs-toggle="collapse" data-bs-target="#prodList_{{ $regla->id }}">
                                        Ver ({{ $regla->productos->count() }})
                                    </button>
                                    <div class="collapse mt-1" id="prodList_{{ $regla->id }}">
                                        <div class="p-2 bg-light rounded border small" style="max-height: 120px; overflow-y: auto;">
                                            @foreach($regla->productos as $p)
                                                <div>• <span class="text-secondary">[{{ $p->codigo }}]</span> {{ $p->nombre }}</div>
                                            @endforeach
                                        </div>
                                    </div>
                                </td>
                                <td class="text-center">
                                    <button type="button" 
                                            onclick="eliminarRegla({{ $regla->id }}, this)" 
                                            class="btn btn-outline-danger btn-sm py-0 px-2" 
                                            title="Eliminar regla">
                                        Eliminar
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center text-muted py-4">No hay ninguna regla de precio registrada para esta tienda.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<!-- Modal para elegir producto de bonificación (Libre Elección) -->
<div class="modal fade" id="modalElegirBonificacion" tabindex="-1" aria-labelledby="modalBonifLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content border-success">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title" id="modalBonifLabel">🎁 Seleccionar Producto de Bonificación (Q0.00)</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-info py-2 mb-3" id="infoCupoBonificacion">
                    Seleccione el producto que entregará sin costo al cliente.
                </div>
                <div class="mb-3">
                    <input type="text" id="buscadorBonificacion" class="form-control" placeholder="Buscar producto por nombre o código...">
                </div>
                <div class="table-responsive" style="max-height: 320px; overflow-y: auto;">
                    <table class="table table-sm table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Producto</th>
                                <th class="text-center">Stock</th>
                                <th class="text-end">Precio Lista</th>
                                <th class="text-center">Acción</th>
                            </tr>
                        </thead>
                        <tbody id="tbodyProductosBonificacion">
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener("DOMContentLoaded", function () {
        const inputBuscador = document.getElementById('buscador-tabla-reglas');
        
        if (inputBuscador) {
            inputBuscador.addEventListener('keyup', function () {
                const termino = this.value.toLowerCase().trim();
                document.querySelectorAll('.fila-regla-row').forEach(function (fila) {
                    let coincidencia = false;
                    fila.querySelectorAll('.text-search').forEach(function(celda) {
                        if (celda.textContent.toLowerCase().indexOf(termino) > -1) {
                            coincidencia = true;
                        }
                    });
                    fila.style.display = coincidencia ? '' : 'none';
                });
            });
        }
    });

    function eliminarRegla(id, boton) {
        if (!confirm('¿Deseas eliminar esta regla de precio?')) return;

        fetch(`/reglas/${id}`, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            }
        })
        .then(res => res.json())
        .then(() => {
            boton.closest('tr').remove();
        })
        .catch(() => alert('No se pudo eliminar la regla.'));
    }
</script>
@endsection
