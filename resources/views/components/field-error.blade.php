@props(['name'])
@error($name)
    <p class="field-error"><x-icon name="alert" class="mt-px size-3.5 shrink-0"/> {{ $message }}</p>
@enderror
