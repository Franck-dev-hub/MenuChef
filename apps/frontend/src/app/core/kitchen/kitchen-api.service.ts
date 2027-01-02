import { HttpClient, HttpErrorResponse } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';
import { Observable, firstValueFrom } from 'rxjs';
import {
  FridgeItem,
  Ingredient,
  KitchenErrors,
  Recipe,
  RecipeDraft,
  RecipeSummary,
  ShoppingList,
  WeekEntry,
} from './kitchen';

/** A write answers the saved value, or the field errors of a 422. */
export type Saved<T> = { ok: true; value: T } | { ok: false; errors: KitchenErrors };

@Injectable({ providedIn: 'root' })
export class KitchenApi {
  private readonly http = inject(HttpClient);

  recipes(): Promise<RecipeSummary[]> {
    return firstValueFrom(this.http.get<RecipeSummary[]>('/api/recipes'));
  }

  /** Null for a missing recipe, or another account's. */
  async recipe(id: number): Promise<Recipe | null> {
    try {
      return await firstValueFrom(this.http.get<Recipe>(`/api/recipes/${id}`));
    } catch (error) {
      if (error instanceof HttpErrorResponse && error.status === 404) {
        return null;
      }
      throw error;
    }
  }

  saveRecipe(draft: RecipeDraft, id?: number): Promise<Saved<Recipe>> {
    return this.saved(
      id === undefined
        ? this.http.post<Recipe>('/api/recipes', draft)
        : this.http.put<Recipe>(`/api/recipes/${id}`, draft),
    );
  }

  async deleteRecipe(id: number): Promise<void> {
    await firstValueFrom(this.http.delete(`/api/recipes/${id}`));
  }

  week(): Promise<WeekEntry[]> {
    return firstValueFrom(this.http.get<WeekEntry[]>('/api/week'));
  }

  async pick(recipe: number, servings: number): Promise<void> {
    await firstValueFrom(this.http.put(`/api/week/${recipe}`, { servings }));
  }

  async drop(recipe: number): Promise<void> {
    await firstValueFrom(this.http.delete(`/api/week/${recipe}`));
  }

  fridge(): Promise<FridgeItem[]> {
    return firstValueFrom(this.http.get<FridgeItem[]>('/api/fridge'));
  }

  saveFridgeItem(item: Ingredient, id?: number): Promise<Saved<FridgeItem>> {
    return this.saved(
      id === undefined
        ? this.http.post<FridgeItem>('/api/fridge', item)
        : this.http.put<FridgeItem>(`/api/fridge/${id}`, item),
    );
  }

  async removeFridgeItem(id: number): Promise<void> {
    await firstValueFrom(this.http.delete(`/api/fridge/${id}`));
  }

  shopping(): Promise<ShoppingList> {
    return firstValueFrom(this.http.get<ShoppingList>('/api/shopping'));
  }

  async bought(item: Ingredient): Promise<void> {
    await firstValueFrom(this.http.post('/api/shopping/bought', item));
  }

  private async saved<T>(request: Observable<T>): Promise<Saved<T>> {
    try {
      return { ok: true, value: await firstValueFrom(request) };
    } catch (error) {
      if (error instanceof HttpErrorResponse && error.status === 422) {
        return { ok: false, errors: (error.error as { errors: KitchenErrors }).errors };
      }
      throw error;
    }
  }
}
