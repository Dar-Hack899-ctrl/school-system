/** شكل استجابة Laravel Resource Collection عند استخدام paginate() */
export interface Paginated<T> {
  data: T[];
  meta: {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
  };
  links: {
    first: string | null;
    last: string | null;
    prev: string | null;
    next: string | null;
  };
}

/** شكل استجابة Laravel Resource Collection بدون ترقيم (get() بدل paginate()) */
export interface SimpleCollection<T> {
  data: T[];
}
