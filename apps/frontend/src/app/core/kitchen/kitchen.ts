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
