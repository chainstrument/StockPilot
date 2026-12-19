/**
 * Erreur renvoyée par l'API au format application/problem+json (RFC 9457, ENF-06).
 */
export interface Violation {
  propertyPath: string
  title: string
}

interface ProblemDetails {
  title?: string
  detail?: string
  violations?: Violation[]
}

export class ApiError extends Error {
  constructor(
    public readonly status: number,
    public readonly title: string,
    public readonly detail: string | null = null,
    public readonly violations: Violation[] = [],
  ) {
    super(detail ?? title)
    this.name = 'ApiError'
  }

  /** Message d'erreur d'un champ de formulaire, s'il y en a un. */
  violationFor(propertyPath: string): string | null {
    return this.violations.find((v) => v.propertyPath === propertyPath)?.title ?? null
  }

  static async fromResponse(response: Response): Promise<ApiError> {
    let problem: ProblemDetails = {}

    if (response.headers.get('Content-Type')?.includes('json')) {
      try {
        problem = (await response.json()) as ProblemDetails
      } catch {
        // Corps illisible : on garde le statut HTTP
      }
    }

    return new ApiError(
      response.status,
      problem.title ?? response.statusText ?? 'Erreur',
      problem.detail ?? null,
      problem.violations ?? [],
    )
  }
}
