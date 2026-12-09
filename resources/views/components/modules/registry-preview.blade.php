@props(['title', 'description', 'route', 'columns', 'empty', 'filters' => [], 'statistics' => [], 'charts' => []])

<x-modules.page-heading :title="$title" :description="$description">
    @isset($actions)
        <x-slot:actions>{{ $actions }}</x-slot:actions>
    @endisset
</x-modules.page-heading>

<x-modules.overview :statistics="$statistics" :charts="$charts" :periods="$charts !== []" />

@metisDemo
    <x-metis.demo-registry :title="$title" :columns="$columns" :filters="$filters"
        :grid="in_array($route, ['products.index', 'admin.products.index'], true)" />
@else
    <x-modules.records :title="$title" :columns="$columns" :empty="$empty">
        @if ($filters !== [])
            <x-slot:filters>
                <x-modules.filters :route="$route">
                    @foreach ($filters as [$name, $label, $type, $options])
                        <x-modules.filter-field :name="$name" :label="$label" :type="$type" :options="$options" />
                    @endforeach
                </x-modules.filters>
            </x-slot:filters>
        @endif
    </x-modules.records>
@endmetisDemo

{{ $slot }}
