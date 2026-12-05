@props(['action', 'confirm' => 'Tem certeza que deseja excluir? Esta ação não pode ser desfeita.', 'label' => 'Excluir', 'small' => true])
<form method="POST" action="{{ $action }}" data-confirm="{{ $confirm }}" class="inline">
    @csrf
    @method('DELETE')
    <button type="submit" {{ $attributes->merge(['class' => ($small ? 'btn-sm ' : '').'btn border border-red-200 bg-white text-red-600 hover:bg-red-50']) }}>
        <x-icon name="trash" class="h-4 w-4" /> {{ $label }}
    </button>
</form>
