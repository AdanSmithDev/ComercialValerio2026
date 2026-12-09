<div class="modal fade" id="newItemModal" tabindex="-1" aria-labelledby="newItemTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header border-0 pb-0">
                <h2 class="modal-title h5" id="newItemTitle">Nuevo registro</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <p class="text-muted">Elige una vista previa de registro.</p>
                <div class="list-group">
                    <a class="list-group-item list-group-item-action" href="{{ route('sales.create', ['metis_demo' => 1]) }}">Nueva venta</a>
                    <a class="list-group-item list-group-item-action" href="{{ route('orders.create', ['metis_demo' => 1]) }}">Pedido a domicilio</a>
                    <a class="list-group-item list-group-item-action" href="{{ route('orders.special.create', ['metis_demo' => 1]) }}">Pedido especial</a>
                </div>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>
