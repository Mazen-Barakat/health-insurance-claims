/**
 * Id of the element that describes a control (its hint or error).
 */
export function fieldDescriptionId(controlId: string): string {
  return `${controlId}-description`
}
