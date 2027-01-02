import { formatQuantity, readable, Unit } from './kitchen';

describe('readable', () => {
  it.each<[string, number, Unit | null, number]>([
    ['grams to the unit', 12.4, 'g', 12],
    ['never zero gram', 0.3, 'g', 1],
    ['grams by five from 100', 133.33, 'g', 135],
    ['millilitres by five from 100', 102.4, 'ml', 100],
    ['kilograms to two decimals', 1.3333, 'kg', 1.33],
    ['centilitres to two decimals', 2.666, 'cl', 2.67],
    ['a tablespoon to the quarter', 0.67, 'tbsp', 0.75],
    ['a tablespoon down to the nearest quarter', 1.1, 'tbsp', 1],
    ['never zero teaspoon', 0.1, 'tsp', 0.25],
    ['a piece to the half', 1.33, 'piece', 1.5],
    ['a count without unit to the half', 2.8, null, 3],
    ['a bunch to the half', 2.2, 'bunch', 2],
    ['a pinch up to the whole', 0.4, 'pinch', 1],
  ])('rounds %s', (_, quantity, unit, expected) => {
    expect(readable(quantity, unit)).toBe(expected);
  });
});

describe('formatQuantity', () => {
  it.each<[string, number, Unit | null, string, string]>([
    ['a simple case as is', 400, 'g', 'fr', '400'],
    ['a third of a recipe in whole grams', 400 / 3, 'g', 'fr', '135'],
    ['kilograms with the French comma', 4 / 3, 'kg', 'fr', '1,33'],
    ['kilograms with the English point', 1.25, 'kg', 'en-GB', '1.25'],
    ['a fraction of a spoon', 2 / 3, 'tbsp', 'fr', '¾'],
    ['a spoon and a half', 1.5, 'tbsp', 'fr', '1 ½'],
    ['a third of three eggs', 4 / 3, 'piece', 'fr', '1 ½'],
    ['whole eggs without fraction', 2, 'piece', 'fr', '2'],
  ])('shows %s', (_, quantity, unit, language, expected) => {
    expect(formatQuantity(quantity, unit, language)).toBe(expected);
  });
});
