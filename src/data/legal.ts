import { business } from './site';

export const legal = {
  version: '2026-12-03.2',
  updatedDisplay: '3 de diciembre de 2026',
  responsibleName: 'PLASTICOS SANTUARIO CAUCASIA S.A.S.',
  taxId: '901725680-9',
  confirmedAddress: business.address,
  privacyContactArea: 'Administración de PLASTICOS SANTUARIO CAUCASIA S.A.S.',
  privacyEmail: 'Santuariofacturacion@gmail.com',
  effectiveDate: '3 de diciembre de 2026',
} as const;

export const legalLinks = {
  terms: '/informacion-legal/',
  privacy: '/politica-tratamiento-datos/',
} as const;
