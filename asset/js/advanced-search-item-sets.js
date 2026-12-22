// "In" / "Not in" condition of the item set filter
// (view/common/advanced-search/item-sets.phtml). Delegated on the document because
// Omeka adds rows to the form after load.
document.addEventListener('change', (event) => {
    const typeSelect = event.target.closest('.item-set-select-type');
    const itemSetSelect = typeSelect && typeSelect.closest('.value').querySelector('.item-set-select');
    if (itemSetSelect) {
        itemSetSelect.name = typeSelect.value === 'not_in' ? 'not_item_set_id[]' : 'item_set_id[]';
    }
});
