import { emptyVariant, variantFields, variantPayload } from '@headless/support/variants';

const saved = { id: 1, name: 'M', sku: null, price: '20.00', stock: 5 };

it('sends the stock only when it was changed', () => {
    expect(variantPayload(variantFields(saved))).toEqual({ id: 1, name: 'M', sku: '', price: '20.00' });
    expect(variantPayload({ ...variantFields(saved), stock: '7' })).toMatchObject({ stock: '7' });
    // Emptied on purpose: from now on it is not counted.
    expect(variantPayload({ ...variantFields(saved), stock: '' })).toMatchObject({ stock: '' });
    expect(variantPayload(variantFields({ ...saved, stock: null }))).not.toHaveProperty('stock');
    expect(variantPayload(emptyVariant())).toMatchObject({ stock: '' });
});
