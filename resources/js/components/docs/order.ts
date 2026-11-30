/**
 * The full id order after moving `id` one step up (-1) or down (+1), ready to POST to a reorder
 * endpoint. Returns null when the move is not possible (already first or last, or unknown id).
 */
export function moveId(
    ids: number[],
    id: number,
    delta: -1 | 1,
): number[] | null {
    const index = ids.indexOf(id);
    const target = index + delta;

    if (index === -1 || target < 0 || target >= ids.length) {
        return null;
    }

    const next = [...ids];
    [next[index], next[target]] = [next[target], next[index]];

    return next;
}
