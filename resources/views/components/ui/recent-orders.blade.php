<section class="card">
    <div class="card-header"><h2 id="recent-orders-title" class="h5 card-title mb-0">Pedidos recientes</h2></div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover mb-0" aria-labelledby="recent-orders-title" @metisDemo x-data="demoDashboard" x-cloak @endmetisDemo>
                <thead class="table-light">
                    <tr>
                        <th scope="col">Pedido</th>
                        <th scope="col">Cliente</th>
                        <th scope="col">Importe</th>
                        <th scope="col">Estado</th>
                        <th scope="col">Fecha</th>
                    </tr>
                </thead>
                <tbody id="recent-orders-table">
                    @metisDemo
                        <template x-for="row in orders" x-bind:key="row.id">
                            <tr>
                                <th scope="row" x-text="row.id"></th>
                                <td x-text="row.cells[1]"></td>
                                <td x-text="row.cells[3]"></td>
                                <td><span class="badge" x-bind:class="'text-bg-' + row.tone" x-text="row.badge"></span></td>
                                <td x-text="row.cells[5]"></td>
                            </tr>
                        </template>
                    @else
                        <tr><td colspan="5" class="text-center text-muted py-4">Sin pedidos disponibles.</td></tr>
                    @endmetisDemo
                </tbody>
            </table>
        </div>
    </div>
</section>
