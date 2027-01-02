export const UNITS = [
  'g',
  'kg',
  'ml',
  'cl',
  'l',
  'piece',
  'tbsp',
  'tsp',
  'bunch',
  'pinch',
] as const;
export type Unit = (typeof UNITS)[number];

const FRACTIONS: Record<number, string> = { 0.25: '¼', 0.5: '½', 0.75: '¾' };
const COUNTED: readonly Unit[] = ['tbsp', 'tsp', 'piece', 'bunch'];

/** A cook reads whole grams, quarter spoons and half eggs: the API rounds the shopping list the same way, in Unit::readable(). */
export function readable(quantity: number, unit: Unit | null): number {
  switch (unit) {
    case 'g':
    case 'ml':
      return quantity < 100 ? Math.max(1, Math.round(quantity)) : Math.round(quantity / 5) * 5;
    case 'kg':
    case 'cl':
    case 'l':
      return Math.round(quantity * 100) / 100;
    case 'tbsp':
    case 'tsp':
      return Math.max(0.25, Math.round(quantity * 4) / 4);
    case 'pinch':
      return Math.ceil(quantity);
    default:
      return Math.max(0.5, Math.round(quantity * 2) / 2);
  }
}

/** "135", "1,33", "1 ½": spoons and pieces show their quarters and halves as fractions. */
export function formatQuantity(quantity: number, unit: Unit | null, language: string): string {
  const value = readable(quantity, unit);
  const whole = Math.trunc(value);
  const fraction = FRACTIONS[value - whole];
  if (fraction !== undefined && (unit === null || COUNTED.includes(unit))) {
    return whole === 0 ? fraction : `${whole} ${fraction}`;
  }

  return new Intl.NumberFormat(language, { maximumFractionDigits: 2 }).format(value);
}

export interface Ingredient {
  name: string;
  quantity: number | null;
  unit: Unit | null;
}

export interface RecipeSummary {
  id: number;
  name: string;
  servings: number;
  ingredientCount: number;
}

export interface Recipe extends RecipeSummary {
  ingredients: Ingredient[];
  steps: string[];
}

export interface RecipeDraft {
  name: string;
  servings: number;
  ingredients: Ingredient[];
  steps: string[];
}

export interface WeekEntry {
  recipe: RecipeSummary;
  servings: number;
}

export interface FridgeItem extends Ingredient {
  id: number;
}

export interface ShoppingItem extends Ingredient {
  inFridge: { quantity: number; unit: Unit } | null;
}

export interface ShoppingList {
  recipes: number;
  items: ShoppingItem[];
  covered: number;
}

/** Field codes of a refused write, such as { name: 'required', 'ingredients.0': 'invalid_quantity' }. */
export type KitchenErrors = Record<string, string>;
