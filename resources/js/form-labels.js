/**
 * Many forms print a <label> next to a field without linking the two, or show a filter with
 * no label at all. Screen readers then announce "edit text", and clicking the label does
 * nothing. Link them here so each form does not have to repeat the ids.
 */
let nextId = 0;

const isNamed = (field) =>
    field.labels?.length || field.hasAttribute('aria-label') || field.hasAttribute('aria-labelledby') || field.title;

/** The nearest label that stands beside the field and belongs to no other field. */
function findLabel(field) {
    let box = field.parentElement;
    for (let depth = 0; box && depth < 3; depth++, box = box.parentElement) {
        const labels = box.querySelectorAll('label:not([for])');
        const fields = box.querySelectorAll('input:not([type=hidden]), select, textarea');
        if (labels.length === 1 && fields.length === 1 && !labels[0].control) return labels[0];
        if (fields.length > 1) return null;
    }
    return null;
}

function fallbackName(field) {
    if (field.placeholder) return field.placeholder;
    if (field.classList.contains('row-checkbox')) return 'Select row';
    if (field.tagName === 'SELECT' && field.options.length) {
        const first = field.options[0].text.replace(/[-—]/g, '').trim();
        if (first && Number.isNaN(Number(first))) return first;
    }
    const model = [...field.attributes].find((a) => a.name.startsWith('wire:model'))?.value || field.name || '';
    const words = model.split('.').pop().replace(/\[\]/g, '').replace(/_/g, ' ').replace(/([a-z])([A-Z])/g, '$1 $2').trim();
    return words ? words[0].toUpperCase() + words.slice(1).toLowerCase() : '';
}

function labelFields(root = document) {
    root.querySelectorAll?.('input:not([type=hidden]):not([type=submit]):not([type=button]), select, textarea').forEach((field) => {
        if (isNamed(field)) return;
        const label = findLabel(field);
        if (label) {
            field.id ||= `field-${++nextId}`;
            label.htmlFor = field.id;
            return;
        }
        const name = fallbackName(field);
        if (name) field.setAttribute('aria-label', name);
    });
}

const start = () => labelFields();
document.addEventListener('DOMContentLoaded', start);
document.addEventListener('livewire:navigated', start);
document.addEventListener('livewire:init', () => {
    window.Livewire.hook('morphed', ({ el }) => labelFields(el));
});
