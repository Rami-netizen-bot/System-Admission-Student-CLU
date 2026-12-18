export const ADMIN_TOKEN_KEY = 'clu_admin_token';
export const ADMIN_USER_KEY = 'clu_admin_user';
export const STUDENT_TOKEN_KEY = 'clu_student_token';
export const STUDENT_USER_KEY = 'clu_student_user';

const safeParse = (raw: string | null) => {
  if (!raw) return {};
  try {
    return JSON.parse(raw) || {};
  } catch {
    return {};
  }
};

export const getAdminToken = (): string | null =>
  localStorage.getItem(ADMIN_TOKEN_KEY) || sessionStorage.getItem(ADMIN_TOKEN_KEY);

export const getAdminUser = (): Record<string, any> =>
  safeParse(
    localStorage.getItem(ADMIN_USER_KEY) || sessionStorage.getItem(ADMIN_USER_KEY)
  );

export const saveAdminSession = (
  token: string,
  user: Record<string, any>,
  remember = true
) => {
  localStorage.removeItem(ADMIN_TOKEN_KEY);
  localStorage.removeItem(ADMIN_USER_KEY);
  sessionStorage.removeItem(ADMIN_TOKEN_KEY);
  sessionStorage.removeItem(ADMIN_USER_KEY);

  const storage = remember ? localStorage : sessionStorage;
  storage.setItem(ADMIN_TOKEN_KEY, token);
  storage.setItem(ADMIN_USER_KEY, JSON.stringify(user));
};

export const clearAdminSession = () => {
  localStorage.removeItem(ADMIN_TOKEN_KEY);
  localStorage.removeItem(ADMIN_USER_KEY);
  sessionStorage.removeItem(ADMIN_TOKEN_KEY);
  sessionStorage.removeItem(ADMIN_USER_KEY);
};

export const getStudentToken = (): string | null =>
  localStorage.getItem(STUDENT_TOKEN_KEY) || sessionStorage.getItem(STUDENT_TOKEN_KEY);

export const getStudentUser = (): Record<string, any> =>
  safeParse(
    localStorage.getItem(STUDENT_USER_KEY) || sessionStorage.getItem(STUDENT_USER_KEY)
  );

export const saveStudentSession = (
  token: string,
  user: Record<string, any>,
  remember = true
) => {
  localStorage.removeItem(STUDENT_TOKEN_KEY);
  localStorage.removeItem(STUDENT_USER_KEY);
  sessionStorage.removeItem(STUDENT_TOKEN_KEY);
  sessionStorage.removeItem(STUDENT_USER_KEY);

  const storage = remember ? localStorage : sessionStorage;
  storage.setItem(STUDENT_TOKEN_KEY, token);
  storage.setItem(STUDENT_USER_KEY, JSON.stringify(user));
};

export const clearStudentSession = () => {
  localStorage.removeItem(STUDENT_TOKEN_KEY);
  localStorage.removeItem(STUDENT_USER_KEY);
  localStorage.removeItem('clu_admission');
  sessionStorage.removeItem(STUDENT_TOKEN_KEY);
  sessionStorage.removeItem(STUDENT_USER_KEY);
};
