/** يحوّل كائن فلاتر إلى Record<string,string> صالح للاستخدام مع HttpClient params،
 *  متجاهلاً القيم الفارغة/undefined/null حتى لا تُرسَل كفلاتر فعلية للـ API. */
export function cleanParams(params: Record<string, unknown>): Record<string, string> {
  const result: Record<string, string> = {};
  Object.entries(params).forEach(([key, value]) => {
    if (value !== undefined && value !== null && value !== '') {
      result[key] = String(value);
    }
  });
  return result;
}
