import { parseAsInteger, parseAsString, useQueryStates } from 'nuqs';

export function useLeadFilters() {
    return useQueryStates(
        {
            q: parseAsString.withDefault(''),
            ciudad: parseAsString.withDefault(''),
            estado: parseAsString.withDefault(''),
            page: parseAsInteger.withDefault(1),
        },
        { history: 'replace' },
    );
}
