/** What a sensitive change asks: the password, or a mailed code without one, and the 2FA code. */
export interface IdentityProof {
  readonly password: string;
  readonly mailCode: string;
  readonly code: string;
}

export const NO_PROOF: IdentityProof = { password: '', mailCode: '', code: '' };
