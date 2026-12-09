{{-- Спільне модальне вікно підтвердження для форм з атрибутом data-confirm --}}
<div id="confirm-modal" class="modal-backdrop" hidden role="dialog" aria-modal="true" aria-labelledby="confirm-title">
    <div class="w-full max-w-md rounded-3xl bg-white p-6 shadow-2xl">
        <div class="flex items-start gap-4">
            <span class="grid size-11 shrink-0 place-items-center rounded-2xl bg-rose-50 text-rose-600">
                <x-icon name="alert" class="size-6"/>
            </span>
            <div>
                <h3 id="confirm-title" class="text-lg font-bold" data-confirm-title>Підтвердьте дію</h3>
                <p class="mt-1 text-sm text-slate-600" data-confirm-text></p>
            </div>
        </div>
        <div class="mt-6 flex justify-end gap-3">
            <button type="button" class="btn-secondary" data-confirm-cancel>Скасувати</button>
            <button type="button" class="btn-danger" data-confirm-ok>Підтвердити</button>
        </div>
    </div>
</div>
